<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/profile.php';
$u=profile_user();
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) {
    header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','내 정보 화면의 입력 양식을 이용해 주세요.');
}
$errors=[]; $displayName=$u['full_name']; $contactValues=contact_values($u);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $action=is_string($_POST['action']??null)?$_POST['action']:'';
    try {
        if ($action==='display_name') {
            $displayName=is_string($_POST['display_name']??null)?trim($_POST['display_name']):'';
            $changed=profile_update_name($u,$_POST);
            audit('profile_update',$changed?'success':'unchanged',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>'display_name','http_status'=>303]);
            unset($GLOBALS['app_user']);
            redirect_to('/account/profile.php',$changed?'표시 이름을 변경했습니다.':'현재 표시 이름을 유지했습니다.');
        }
        if ($action==='contact') {
            $contactValues=contact_values($_POST);
            $changed=profile_update_contact($u,$_POST);
            audit('profile_update',$changed?'success':'unchanged',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>'fictional_contact','http_status'=>303]);
            unset($GLOBALS['app_user']);
            redirect_to('/account/profile.php',$changed?'연락처와 주소를 변경했습니다.':'현재 연락처와 주소를 유지했습니다.');
        }
        if ($action==='password') {
            $newHash=profile_change_password($u,$_POST);
            audit('password_change','success',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>'member_current_password_verified','http_status'=>303]);
            session_regenerate_id(true);
            $_SESSION['credential_stamp']=hash('sha256',$newHash);
            $_SESSION['csrf']=bin2hex(random_bytes(24));
            unset($GLOBALS['app_user']);
            redirect_to('/account/profile.php','비밀번호를 변경했습니다. 현재 화면에서는 계속 이용할 수 있으며, 다른 기기에서는 다시 로그인해 주세요.');
        }
        throw new ProfileProblem(['display_name'=>'화면의 변경 버튼을 이용해 주세요.'],'unsupported_action');
    } catch (ProfileProblem $ex) {
        $errors=$ex->errors; http_response_code($ex->httpStatus);
        audit($action==='password'?'password_change':'profile_update','denied',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
    }
}
page_header('내 정보','customer'); sub_hero('내 정보','나의 표시 이름과 비밀번호를 안전하게 관리하세요.','나의 이용내역');
?>
<main id="main" class="container content-section">
<nav class="section-links" aria-label="나의 서비스"><a href="/account/">나의 이용내역</a><a class="selected" aria-current="page" href="/account/profile.php">내 정보</a><a href="/account/reservations.php">나의 신청</a><a href="/customer/tickets.php">나의 고객의 소리</a></nav>
<?php if($errors):?><div class="form-error" role="alert"><strong>입력한 내용을 확인해 주세요.</strong><ul><?php foreach($errors as $field=>$message):?><li><a href="#<?=e($field)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<section class="panel service-form-panel"><h2>회원 기본 정보</h2><dl class="meta-grid"><div><dt>아이디</dt><dd><?=e($u['username'])?></dd></div><div><dt>계정 유형</dt><dd>일반 회원</dd></div><div><dt>가입일</dt><dd><?=e(substr($u['created_at'],0,10))?></dd></div></dl>
<form class="service-form" method="post" action="/account/profile.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="display_name">
<label for="display_name">표시 이름 (별명)</label><input id="display_name" name="display_name" type="text" minlength="2" maxlength="30" autocomplete="nickname" required value="<?=e($displayName)?>" aria-describedby="display_name-hint<?=isset($errors['display_name'])?' display_name-error':''?>" <?=isset($errors['display_name'])?'aria-invalid="true"':''?>>
<small id="display_name-hint">한글·영문·숫자·공백·밑줄·점·하이픈으로 2~30자 입력해 주세요.</small><?php if(isset($errors['display_name'])):?><p class="form-error" id="display_name-error"><?=e($errors['display_name'])?></p><?php endif;?>
<button class="button" type="submit">표시 이름 변경</button></form></section>
<section class="panel service-form-panel"><h2>연락처와 주소</h2><p>가입 안내에 맞는 정보만 입력해 주세요. 이메일·문자 인증 및 발송은 지원하지 않습니다.</p><form class="service-form" method="post" action="/account/profile.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="contact"><?php contact_fields($contactValues,$errors); ?><button class="button" type="submit">연락처와 주소 저장</button></form></section>
<section class="panel service-form-panel"><h2>비밀번호 변경</h2><p>현재 비밀번호를 확인한 뒤 새 비밀번호로 변경합니다.</p>
<form class="service-form" method="post" action="/account/profile.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="password">
<label for="current_password">현재 비밀번호</label><input id="current_password" name="current_password" type="password" maxlength="1024" autocomplete="current-password" required <?=isset($errors['current_password'])?'aria-invalid="true" aria-describedby="current_password-error"':''?>>
<?php if(isset($errors['current_password'])):?><p class="form-error" id="current_password-error"><?=e($errors['current_password'])?></p><?php endif;?>
<label for="new_password">새 비밀번호</label><input id="new_password" name="new_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required aria-describedby="new_password-hint<?=isset($errors['new_password'])?' new_password-error':''?>" <?=isset($errors['new_password'])?'aria-invalid="true"':''?>>
<small id="new_password-hint">공백 없이 영문과 숫자를 포함한 10~72자. 기호도 사용할 수 있습니다.</small><?php if(isset($errors['new_password'])):?><p class="form-error" id="new_password-error"><?=e($errors['new_password'])?></p><?php endif;?>
<label for="new_password_confirmation">새 비밀번호 확인</label><input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required <?=isset($errors['new_password_confirmation'])?'aria-invalid="true" aria-describedby="new_password_confirmation-error"':''?>>
<?php if(isset($errors['new_password_confirmation'])):?><p class="form-error" id="new_password_confirmation-error"><?=e($errors['new_password_confirmation'])?></p><?php endif;?>
<button class="button" type="submit">비밀번호 변경</button></form><p class="muted">변경 후 다른 기기의 로그인은 만료되며 새 비밀번호로 다시 로그인해야 합니다.</p></section>
<section class="panel service-form-panel"><h2>비밀번호 찾기 질문</h2><p>로그인 중 미리 질문과 답변을 설정하거나 변경할 수 있습니다. 기억하기 쉬운 답변을 설정하세요.</p><a class="button button-outline" href="/account/question.php">질문과 답변 관리 →</a></section>
<section class="panel service-form-panel"><h2>비밀번호 복구 준비</h2><p>비밀번호를 잊었을 때 쓸 일회용 복구코드를 미리 발급받아 안전한 곳에 보관하세요. 복구코드는 발급 시 한 번만 표시됩니다.</p><p class="muted">비밀번호를 변경하면 기존 복구코드는 만료됩니다. 변경 후 새 코드를 발급해 주세요.</p><a class="button button-outline" href="/account/recovery.php">복구코드 관리 →</a></section>
</main><?php page_footer(); ?>
