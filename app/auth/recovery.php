<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap.php';

final class RecoveryProblem extends RuntimeException {
    public function __construct(public readonly array $errors, public readonly string $reason, public readonly int $httpStatus=422) {
        parent::__construct('Account recovery rejected: '.$reason);
    }
}

function recovery_unavailable(): RecoveryProblem {
    return new RecoveryProblem(['recovery_code'=>'아이디 또는 복구코드를 확인해 주세요. 사용할 수 있는 복구코드가 필요합니다.'],'recovery_unavailable');
}

function recovery_normalize_code(mixed $value): ?string {
    if (!is_string($value) || strlen($value)>128) { return null; }
    $compact=str_replace([" ","\t","\r","\n",'-'],'',strtoupper($value));
    return preg_match('/\AHAP([A-F0-9]{64})\z/',$compact,$matches)?$matches[1]:null;
}

function recovery_status(array $u): array {
    $record=query('SELECT issued_at,used_at,credential_stamp FROM account_recovery_codes WHERE user_id=?',[$u['id']])->fetch();
    if (!$record) { return ['state'=>'none']; }
    $state=$record['used_at']!==null?'used':(hash_equals($record['credential_stamp'],hash('sha256',$u['password_hash']))?'active':'outdated');
    return ['state'=>$state,'issued_at'=>$record['issued_at'],'used_at'=>$record['used_at']];
}

/** Plaintext is returned only to the immediate, authenticated issuance response. */
function recovery_issue(array $u, array $input): string {
    if ($u['role']!=='VISITOR') { throw new RecoveryProblem([],'visitor_only',403); }
    $password=is_string($input['current_password']??null)?$input['current_password']:'';
    if ($password==='' || strlen($password)>1024 || !password_verify($password,$u['password_hash'])) {
        throw new RecoveryProblem(['current_password'=>'현재 비밀번호를 확인해 주세요.'],'invalid_current_password');
    }
    $plain=strtoupper(bin2hex(random_bytes(32)));
    $digest=hash('sha256',$plain); $stamp=hash('sha256',$u['password_hash']); $pdo=db();
    try {
        $pdo->beginTransaction();
        // Account first, code second: the same order as anonymous consumption.
        $current=query('SELECT role,account_status,password_hash FROM users WHERE id=? FOR UPDATE',[$u['id']])->fetch();
        if (!$current || $current['role']!=='VISITOR' || $current['account_status']!=='ACTIVE' || !hash_equals($current['password_hash'],$u['password_hash'])) {
            throw new RecoveryProblem(['current_password'=>'계정이 변경되었습니다. 다시 로그인한 뒤 확인해 주세요.'],'account_changed',409);
        }
        $exists=query('SELECT user_id FROM account_recovery_codes WHERE user_id=? FOR UPDATE',[$u['id']])->fetchColumn();
        if ($exists) {
            query('UPDATE account_recovery_codes SET code_hash=?,credential_stamp=?,issued_at=NOW(),used_at=NULL WHERE user_id=?',[$digest,$stamp,$u['id']]);
        } else {
            query('INSERT INTO account_recovery_codes(user_id,code_hash,credential_stamp) VALUES(?,?,?)',[$u['id'],$digest,$stamp]);
        }
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
    return 'HAP-'.implode('-',str_split($plain,8));
}

function recovery_password_fields(array $input): string {
    $password=is_string($input['new_password']??null)?$input['new_password']:'';
    $confirmation=is_string($input['new_password_confirmation']??null)?$input['new_password_confirmation']:'';
    $errors=[];
    if (!preg_match('/\A[\x21-\x7e]{10,72}\z/',$password) || !preg_match('/[A-Za-z]/',$password) || !preg_match('/[0-9]/',$password)) {
        $errors['new_password']='새 비밀번호는 공백 없이 영문과 숫자를 포함해 10~72자로 입력해 주세요. 기호도 사용할 수 있습니다.';
    }
    if ($confirmation==='' || !hash_equals($password,$confirmation)) { $errors['new_password_confirmation']='새 비밀번호 확인이 일치하지 않습니다.'; }
    if ($errors) { throw new RecoveryProblem($errors,'invalid_password_fields'); }
    return $password;
}

function recovery_reset_password(array $input): int {
    $password=recovery_password_fields($input);
    $username=is_string($input['username']??null)?trim($input['username']):'';
    $code=recovery_normalize_code($input['recovery_code']??null);
    if ($username==='' || !mb_check_encoding($username,'UTF-8') || mb_strlen($username)>50 || preg_match('/[\x00-\x1f\x7f]/',$username) || !$code) { throw recovery_unavailable(); }
    $digest=hash('sha256',$code); $pdo=db();
    try {
        $pdo->beginTransaction();
        $u=query('SELECT * FROM users WHERE username=? LIMIT 1 FOR UPDATE',[$username])->fetch();
        if (!$u || $u['role']!=='VISITOR' || $u['account_status']!=='ACTIVE') { throw recovery_unavailable(); }
        $record=query('SELECT * FROM account_recovery_codes WHERE user_id=? FOR UPDATE',[$u['id']])->fetch();
        if (!$record || $record['used_at']!==null || !hash_equals($record['credential_stamp'],hash('sha256',$u['password_hash'])) || !hash_equals($record['code_hash'],$digest)) { throw recovery_unavailable(); }
        if (password_verify($password,$u['password_hash'])) {
            throw new RecoveryProblem(['new_password'=>'이전과 다른 새 비밀번호를 입력해 주세요.'],'unchanged_password');
        }
        $newHash=password_hash($password,PASSWORD_DEFAULT);
        if ($newHash===false) { throw new RuntimeException('Unable to prepare recovered member credentials'); }
        if (!query("UPDATE users SET password_hash=? WHERE id=? AND role='VISITOR' AND account_status='ACTIVE' AND BINARY password_hash=?",[$newHash,$u['id'],$u['password_hash']])->rowCount()) { throw recovery_unavailable(); }
        if (!query('UPDATE account_recovery_codes SET used_at=NOW() WHERE user_id=? AND used_at IS NULL AND code_hash=? AND credential_stamp=?',[$u['id'],$digest,$record['credential_stamp']])->rowCount()) { throw recovery_unavailable(); }
        $pdo->commit(); return (int)$u['id'];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}
