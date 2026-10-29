<?php
declare(strict_types=1);
require_once __DIR__.'/recovery.php';

function recovery_questions(): array {
    return [
        'imaginary_place'=>'기억하는 공항 이름은 무엇인가요?',
        'imaginary_character'=>'기억하는 캐릭터 이름은 무엇인가요?',
        'imaginary_word'=>'기억할 수 있는 나만의 단어는 무엇인가요?',
    ];
}
function question_answer(mixed $answer): ?string {
    if (!is_string($answer) || !mb_check_encoding($answer,'UTF-8')) { return null; }
    $answer=trim($answer);
    if (mb_strlen($answer)<2 || mb_strlen($answer)>100 || preg_match('/[\x00-\x1f\x7f]/',$answer)) { return null; }
    return $answer;
}
function question_validate(array $input): array {
    $key=is_string($input['question_key']??null)?$input['question_key']:'';
    $answer=question_answer($input['question_answer']??null);
    $errors=[];
    if (!isset(recovery_questions()[$key])) { $errors['question_key']='비밀번호 찾기 질문을 선택해 주세요.'; }
    if ($answer===null) { $errors['question_answer']='답변은 2~100자로 입력해 주세요.'; }
    if ($errors) { throw new RecoveryProblem($errors,'invalid_question'); }
    return ['key'=>$key,'answer'=>$answer];
}
function question_hash(string $answer): string {
    // Hashing the complete UTF-8 answer first avoids bcrypt's 72-byte truncation.
    $hash=password_hash(hash('sha256',$answer),PASSWORD_DEFAULT);
    if ($hash===false) { throw new RuntimeException('Unable to prepare recovery answer'); }
    return $hash;
}
function question_store(int $userId, array $data): void {
    query('INSERT INTO account_recovery_questions(user_id,question_key,answer_hash) VALUES(?,?,?) ON DUPLICATE KEY UPDATE question_key=VALUES(question_key),answer_hash=VALUES(answer_hash),updated_at=NOW()',[$userId,$data['key'],question_hash($data['answer'])]);
}
function question_update(array $u, array $input): void {
    $data=question_validate($input);
    $password=is_string($input['current_password']??null)?$input['current_password']:'';
    if ($password==='' || strlen($password)>1024 || !password_verify($password,$u['password_hash'])) {
        throw new RecoveryProblem(['current_password'=>'현재 비밀번호를 확인해 주세요.'],'invalid_current_password');
    }
    $pdo=db();
    try {
        $pdo->beginTransaction();
        $current=query('SELECT role,account_status,password_hash FROM users WHERE id=? FOR UPDATE',[$u['id']])->fetch();
        if (!$current || $current['role']!=='VISITOR' || $current['account_status']!=='ACTIVE' || !hash_equals($current['password_hash'],$u['password_hash'])) {
            throw new RecoveryProblem(['current_password'=>'계정이 변경되었습니다. 다시 로그인해 주세요.'],'account_changed',409);
        }
        question_store((int)$u['id'],$data);
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}
function question_username(mixed $value): string {
    $v=is_string($value)?strtolower(trim($value)):'';
    return preg_match('/\A[a-z][a-z0-9_]{3,29}\z/',$v)?$v:'';
}
function question_lookup(string $username): ?string {
    if ($username==='') { return null; }
    $key=query("SELECT q.question_key FROM account_recovery_questions q JOIN users u ON u.id=q.user_id WHERE u.username=? AND u.role='VISITOR' AND u.account_status='ACTIVE'",[$username])->fetchColumn();
    return is_string($key) && isset(recovery_questions()[$key]) ? $key : null;
}
function question_unavailable(): RecoveryProblem {
    return new RecoveryProblem(['question_answer'=>'아이디 또는 답변을 확인해 주세요. 질문이 설정된 일반 회원 계정만 이용할 수 있습니다.'],'question_unavailable');
}
function question_reset(array $input, string $ip): int {
    $password=recovery_password_fields($input);
    $username=question_username($input['username']??null);
    $answer=question_answer($input['question_answer']??null);
    // Two independent persistent limits protect one account across sessions and one source across accounts.
    $scopes=[hash('sha256','account:'.$username),hash('sha256','ip:'.$ip)]; sort($scopes);
    $pdo=db();
    try {
        $pdo->beginTransaction();
        foreach ($scopes as $scope) {
            query('INSERT INTO recovery_question_attempts(scope_hash,attempts,window_started) VALUES(?,0,NOW()) ON DUPLICATE KEY UPDATE scope_hash=VALUES(scope_hash)',[$scope]);
            query('UPDATE recovery_question_attempts SET attempts=0,window_started=NOW() WHERE scope_hash=? AND window_started < DATE_SUB(NOW(), INTERVAL 15 MINUTE)',[$scope]);
        }
        $accountScope=hash('sha256','account:'.$username); $ipScope=hash('sha256','ip:'.$ip);
        $counts=[];
        foreach ($scopes as $scope) { $counts[$scope]=(int)query('SELECT attempts FROM recovery_question_attempts WHERE scope_hash=? FOR UPDATE',[$scope])->fetchColumn(); }
        if ($counts[$accountScope]>=5 || $counts[$ipScope]>=40) {
            $pdo->commit(); throw new RecoveryProblem(['question_answer'=>'시도 횟수가 많습니다. 15분 후 다시 시도해 주세요.'],'rate_limited',429);
        }
        $u=$username!==''?query("SELECT u.id,u.password_hash,q.answer_hash FROM users u LEFT JOIN account_recovery_questions q ON q.user_id=u.id WHERE u.username=? AND u.role='VISITOR' AND u.account_status='ACTIVE' FOR UPDATE",[$username])->fetch():false;
        if (!$u || !$u['answer_hash'] || $answer===null || !password_verify(hash('sha256',$answer),$u['answer_hash'])) {
            foreach ($scopes as $scope) { query('UPDATE recovery_question_attempts SET attempts=attempts+1 WHERE scope_hash=?',[$scope]); }
            $pdo->commit(); throw question_unavailable();
        }
        if (password_verify($password,$u['password_hash'])) { throw new RecoveryProblem(['new_password'=>'이전과 다른 새 비밀번호를 입력해 주세요.'],'unchanged_password'); }
        $newHash=password_hash($password,PASSWORD_DEFAULT);
        if ($newHash===false) { throw new RuntimeException('Unable to prepare recovered member credentials'); }
        query("UPDATE users SET password_hash=? WHERE id=? AND role='VISITOR' AND account_status='ACTIVE'",[$newHash,$u['id']]);
        query('DELETE FROM recovery_question_attempts WHERE scope_hash=?',[$accountScope]);
        $pdo->commit(); return (int)$u['id'];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}
