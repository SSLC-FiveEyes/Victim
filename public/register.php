<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/registration.php';
start_app_session();
if ($current=user()) { redirect_to(home_for($current)); }
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) {
    header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','회원가입 화면의 입력 양식을 이용해 주세요.');
}
$values=['username'=>'','display_name'=>'','agree'=>false]; $contactValues=contact_values([]); $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $values=registration_public_values($_POST); $contactValues=contact_values($_POST);
    try {
        $id=register_visitor($_POST);
        audit('register','success',['object_type'=>'user','object_id'=>$id,'username'=>$values['username'],'reason'=>'visitor_self_service','http_status'=>303]);
        session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
        redirect_to('/login.php','회원가입이 완료되었습니다. 로그인 후 내 정보에서 비밀번호 복구코드를 발급해 보관해 주세요.');
    } catch (RegistrationProblem $ex) {
        $errors=$ex->errors; http_response_code($ex->httpStatus);
        audit('register','denied',['reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
    }
}
page_header('일반 이용자 회원가입');
?>
<main id="main" class="login-section register-section container">
<section class="login-intro"><span class="eyebrow">JOIN MY HANEUL</span><h1>나의 공항 이용을<br>편리하게 이어가세요.</h1><p>일반 이용자 계정을 만들고<br>신청 내역과 고객의 소리를 이용할 수 있습니다.</p>
<div class="login-benefit"><?=icon('clock',28)?><div><strong>신청 내역을 한 곳에서</strong><p>주차 등 신청 내역과 취소를 확인하세요.</p></div></div>
<div class="login-benefit"><?=icon('user',28)?><div><strong>나의 문의와 답변</strong><p>작성한 문의와 담당 부서의 답변을 확인하세요.</p></div></div>
<div class="info-box"><h2>계정 이용 안내</h2><p>이름 대신 별명을 사용하고, 연락처·주소와 질문 답변은 실제 정보가 아닌 가상의 정보만 입력해 주세요. 이메일·문자 인증과 발송은 지원하지 않습니다.</p><p>직원·협력업체 계정은 담당자가 별도로 발급합니다. 회원가입으로 업무 권한이 부여되지는 않습니다.</p></div>
<a class="inline-link" href="/resources.php">누리집 이용안내 →</a></section>
<section class="login-card"><div class="login-card-title"><?=icon('user',30)?><h2>일반 이용자 회원가입</h2><p>계정과 연락처 정보를 입력해 주세요.</p></div>
<?php if($errors):?><div class="form-error" role="alert" tabindex="-1"><strong>입력한 내용을 확인해 주세요.</strong><ul><?php foreach($errors as $key=>$message):?><li><a href="#<?=e($key)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<form class="service-form" method="post" action="/register.php">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label for="username">아이디</label><input id="username" name="username" type="text" minlength="4" maxlength="30" pattern="[A-Za-z][A-Za-z0-9_]{3,29}" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?=e($values['username'])?>" aria-describedby="username-hint<?=isset($errors['username'])?' username-error':''?>" <?=isset($errors['username'])?'aria-invalid="true"':''?>>
<small id="username-hint">영문으로 시작하는 4~30자의 영문·숫자·밑줄(_). 영문은 소문자로 저장됩니다.</small><?php if(isset($errors['username'])):?><p id="username-error" class="form-error"><?=e($errors['username'])?></p><?php endif;?>
<label for="display_name">표시 이름 (별명)</label><input id="display_name" name="display_name" type="text" minlength="2" maxlength="30" autocomplete="nickname" required value="<?=e($values['display_name'])?>" aria-describedby="display_name-hint<?=isset($errors['display_name'])?' display_name-error':''?>" <?=isset($errors['display_name'])?'aria-invalid="true"':''?>>
<small id="display_name-hint">실명 대신 사용할 별명을 2~30자로 입력해 주세요.</small><?php if(isset($errors['display_name'])):?><p id="display_name-error" class="form-error"><?=e($errors['display_name'])?></p><?php endif;?>
<label for="password">비밀번호</label><input id="password" name="password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required aria-describedby="password-hint<?=isset($errors['password'])?' password-error':''?>" <?=isset($errors['password'])?'aria-invalid="true"':''?>>
<small id="password-hint">공백 없이 영문과 숫자를 포함한 10~72자. 기호도 사용할 수 있습니다.</small><?php if(isset($errors['password'])):?><p id="password-error" class="form-error"><?=e($errors['password'])?></p><?php endif;?>
<label for="password_confirmation">비밀번호 확인</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required <?=isset($errors['password_confirmation'])?'aria-invalid="true" aria-describedby="password_confirmation-error"':''?>>
<?php if(isset($errors['password_confirmation'])):?><p id="password_confirmation-error" class="form-error"><?=e($errors['password_confirmation'])?></p><?php endif;?>
<h3>연락처와 주소</h3><?php contact_fields($contactValues,$errors); ?>
<label for="question_key">비밀번호 찾기 질문</label><select id="question_key" name="question_key" required><option value="">질문을 선택해 주세요</option><?php foreach(recovery_questions() as $key=>$label):?><option value="<?=e($key)?>" <?=($_POST['question_key']??'')===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select><?php if(isset($errors['question_key'])):?><p class="form-error"><?=e($errors['question_key'])?></p><?php endif;?>
<label for="question_answer">질문에 대한 답변</label><input id="question_answer" name="question_answer" type="password" minlength="2" maxlength="100" autocomplete="off" required aria-describedby="question-hint"><small id="question-hint">답변은 2~100자로 입력해 주세요. 변환하여 저장하며 다시 표시하지 않습니다.</small><?php if(isset($errors['question_answer'])):?><p class="form-error"><?=e($errors['question_answer'])?></p><?php endif;?>
<div class="info-box"><strong>저장하는 정보와 서비스 범위</strong><p>아이디·표시 이름·이메일·휴대전화·주소·비밀번호 찾기 질문과 복원할 수 없도록 변환한 비밀번호·질문 답변 정보로 계정을 관리하고, 로그인 후 작성한 문의와 신청 내역을 연결합니다. 실제 발권·결제·주차면 확보는 이루어지지 않습니다.</p></div>
<label for="agree"><input id="agree" name="agree" type="checkbox" value="1" required <?=$values['agree']?'checked':''?> <?=isset($errors['agree'])?'aria-invalid="true" aria-describedby="agree-error"':''?>> 위 계정 정보 저장과 서비스 이용 안내를 확인했습니다.</label>
<?php if(isset($errors['agree'])):?><p id="agree-error" class="form-error"><?=e($errors['agree'])?></p><?php endif;?>
<button class="button full-width" type="submit">회원가입 완료 <?=icon('arrow',19)?></button></form>
<div class="login-help"><strong>이미 계정이 있나요?</strong><p><a class="inline-link" href="/login.php">로그인으로 이동 →</a></p></div>
</section></main><?php page_footer(); ?>
