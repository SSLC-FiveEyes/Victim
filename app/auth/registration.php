<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap.php';
require_once __DIR__.'/questions.php';
require_once __DIR__.'/contact.php';

final class RegistrationProblem extends RuntimeException {
    public function __construct(public readonly array $errors, public readonly string $reason, public readonly int $httpStatus=422) {
        parent::__construct('Visitor registration rejected: '.$reason);
    }
}

/** Only safe, nonsensitive values may be shown again after a failed submission. */
function registration_public_values(array $input): array {
    return [
        'username'=>is_string($input['username']??null)?strtolower(trim($input['username'])):'',
        'display_name'=>is_string($input['display_name']??null)?trim($input['display_name']):'',
        'agree'=>($input['agree']??null)==='1',
    ];
}

function registration_validate(array $input): array {
    $values=registration_public_values($input); $errors=[];
    $password=is_string($input['password']??null)?$input['password']:'';
    $confirmation=is_string($input['password_confirmation']??null)?$input['password_confirmation']:'';
    if (!preg_match('/\A[a-z][a-z0-9_]{3,29}\z/',$values['username'])) {
        $errors['username']='아이디는 영문으로 시작하는 4~30자의 영문·숫자·밑줄(_)로 입력해 주세요.';
    }
    if (!preg_match('/\A[\p{L}\p{M}\p{N} _.\-]{2,30}\z/u',$values['display_name'])) {
        $errors['display_name']='표시 이름은 한글·영문·숫자·공백·밑줄·점·하이픈으로 2~30자 입력해 주세요.';
    }
    // The existing login supports password_hash() hashes. ASCII input avoids bcrypt's 72-byte truncation.
    if (!preg_match('/\A[\x21-\x7e]{10,72}\z/',$password) || !preg_match('/[A-Za-z]/',$password) || !preg_match('/[0-9]/',$password)) {
        $errors['password']='비밀번호는 공백 없이 영문과 숫자를 포함해 10~72자로 입력해 주세요. 기호도 사용할 수 있습니다.';
    }
    if ($confirmation==='' || !hash_equals($password,$confirmation)) { $errors['password_confirmation']='비밀번호 확인이 일치하지 않습니다.'; }
    if (!$values['agree']) { $errors['agree']='계정 정보 저장과 가상 서비스 이용 안내를 확인해 주세요.'; }
    try { $question=question_validate($input); } catch (RecoveryProblem $ex) { $errors=array_merge($errors,$ex->errors); }
    try { $contact=contact_validate($input); } catch (ContactProblem $ex) { $errors=array_merge($errors,$ex->errors); }
    if ($errors) { throw new RegistrationProblem($errors,'invalid_fields'); }
    return ['username'=>$values['username'],'display_name'=>$values['display_name'],'password'=>$password,'question'=>$question,'contact'=>$contact];
}

function register_visitor(array $input): int {
    $data=registration_validate($input);
    if (query('SELECT 1 FROM users WHERE username=? LIMIT 1',[$data['username']])->fetchColumn()) {
        throw new RegistrationProblem(['username'=>'이미 사용 중인 아이디입니다. 다른 아이디를 입력해 주세요.'],'duplicate_username',409);
    }
    $hash=password_hash($data['password'],PASSWORD_DEFAULT);
    if ($hash===false) { throw new RuntimeException('Unable to prepare visitor credentials'); }
    try {
        db()->beginTransaction();
        // Role, membership and account state are server-owned; submitted privileged fields are never bound.
        query("INSERT INTO users(username,password_hash,full_name,role,department_id,company_id,account_status,email,phone,postal_code,address,address_detail) VALUES(?,?,?,'VISITOR',NULL,NULL,'ACTIVE',?,?,?,?,?)",[$data['username'],$hash,$data['display_name'],$data['contact']['email'],$data['contact']['phone'],$data['contact']['postal_code'],$data['contact']['address'],$data['contact']['address_detail']]);
        $id=(int)db()->lastInsertId();
        question_store($id,$data['question']);
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) { db()->rollBack(); }
        if ($ex instanceof PDOException && (int)($ex->errorInfo[1]??0)===1062) {
            throw new RegistrationProblem(['username'=>'이미 사용 중인 아이디입니다. 다른 아이디를 입력해 주세요.'],'duplicate_username',409);
        }
        throw $ex;
    }
    return $id;
}
