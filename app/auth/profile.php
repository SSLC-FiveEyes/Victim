<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap.php';
require_once __DIR__.'/contact.php';

final class ProfileProblem extends RuntimeException {
    public function __construct(public readonly array $errors, public readonly string $reason, public readonly int $httpStatus=422) {
        parent::__construct('Member profile update rejected: '.$reason);
    }
}

function profile_user(): array {
    $u=login_required();
    if ($u['role']!=='VISITOR') {
        audit('profile_access','denied',['reason'=>'visitor_only','http_status'=>403]);
        abort_page(403,'일반 회원 전용 화면입니다','직원·협력업체 계정 정보는 업무 담당자를 통해 관리해 주세요.');
    }
    return $u;
}

function profile_display_name(array $input): string {
    $name=is_string($input['display_name']??null)?trim($input['display_name']):'';
    if (!preg_match('/\A[\p{L}\p{M}\p{N} _.\-]{2,30}\z/u',$name)) {
        throw new ProfileProblem(['display_name'=>'표시 이름은 한글·영문·숫자·공백·밑줄·점·하이픈으로 2~30자 입력해 주세요.'],'invalid_display_name');
    }
    return $name;
}

function profile_update_name(array $u, array $input): bool {
    if ($u['role']!=='VISITOR') { throw new ProfileProblem([],'visitor_only',403); }
    $name=profile_display_name($input);
    if ($name===$u['full_name']) { return false; }
    // Target, membership and credential version come from the authenticated account only.
    $changed=query("UPDATE users SET full_name=? WHERE id=? AND role='VISITOR' AND account_status='ACTIVE' AND BINARY password_hash=?",[$name,$u['id'],$u['password_hash']])->rowCount();
    if (!$changed) { throw new ProfileProblem(['display_name'=>'계정 상태가 변경되었습니다. 화면을 새로 열고 다시 확인해 주세요.'],'account_changed',409); }
    return true;
}

function profile_new_password(array $input): array {
    $old=is_string($input['current_password']??null)?$input['current_password']:'';
    $new=is_string($input['new_password']??null)?$input['new_password']:'';
    $confirmation=is_string($input['new_password_confirmation']??null)?$input['new_password_confirmation']:'';
    $errors=[];
    if ($old==='' || strlen($old)>1024) { $errors['current_password']='현재 비밀번호를 입력해 주세요.'; }
    if (!preg_match('/\A[\x21-\x7e]{10,72}\z/',$new) || !preg_match('/[A-Za-z]/',$new) || !preg_match('/[0-9]/',$new)) {
        $errors['new_password']='새 비밀번호는 공백 없이 영문과 숫자를 포함해 10~72자로 입력해 주세요. 기호도 사용할 수 있습니다.';
    }
    if ($confirmation==='' || !hash_equals($new,$confirmation)) { $errors['new_password_confirmation']='새 비밀번호 확인이 일치하지 않습니다.'; }
    if ($errors) { throw new ProfileProblem($errors,'invalid_password_fields'); }
    return ['current'=>$old,'new'=>$new];
}

function profile_change_password(array $u, array $input): string {
    if ($u['role']!=='VISITOR') { throw new ProfileProblem([],'visitor_only',403); }
    $passwords=profile_new_password($input);
    if (!password_verify($passwords['current'],$u['password_hash'])) {
        throw new ProfileProblem(['current_password'=>'현재 비밀번호가 일치하지 않습니다.'],'invalid_current_password');
    }
    if (password_verify($passwords['new'],$u['password_hash'])) {
        throw new ProfileProblem(['new_password'=>'현재 비밀번호와 다른 새 비밀번호를 입력해 주세요.'],'unchanged_password');
    }
    $newHash=password_hash($passwords['new'],PASSWORD_DEFAULT);
    if ($newHash===false) { throw new RuntimeException('Unable to prepare updated member credentials'); }
    $changed=query("UPDATE users SET password_hash=? WHERE id=? AND role='VISITOR' AND account_status='ACTIVE' AND BINARY password_hash=?",[$newHash,$u['id'],$u['password_hash']])->rowCount();
    if (!$changed) { throw new ProfileProblem(['current_password'=>'다른 화면에서 계정이 변경되었습니다. 다시 로그인한 뒤 확인해 주세요.'],'account_changed',409); }
    return $newHash;
}

function profile_update_contact(array $u, array $input): bool {
    if ($u['role']!=='VISITOR') { throw new ProfileProblem([],'visitor_only',403); }
    try { $data=contact_validate($input); } catch (ContactProblem $ex) { throw new ProfileProblem($ex->errors,'invalid_contact'); }
    $old=contact_values($u);
    if ($data===$old) { return false; }
    $changed=query("UPDATE users SET email=?,phone=?,postal_code=?,address=?,address_detail=? WHERE id=? AND role='VISITOR' AND account_status='ACTIVE' AND BINARY password_hash=?",[$data['email'],$data['phone'],$data['postal_code'],$data['address'],$data['address_detail'],$u['id'],$u['password_hash']])->rowCount();
    if (!$changed) { throw new ProfileProblem(['email'=>'계정 상태가 변경되었습니다. 다시 로그인해 주세요.'],'account_changed',409); }
    return true;
}
