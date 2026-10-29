<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/recovery.php';
if ($current=user()) { redirect_to($current['role']==='VISITOR'?'/account/profile.php':home_for($current)); }
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','비밀번호 복구 화면의 양식을 이용해 주세요.'); }
$errors=[]; $username='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $username=is_string($_POST['username']??null)?trim($_POST['username']):'';
    try {
        $id=recovery_reset_password($_POST);
        audit('password_recovery','success',['object_type'=>'user','object_id'=>$id,'reason'=>'one_time_code_consumed','http_status'=>303]);
        session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
        redirect_to('/login.php','비밀번호를 재설정했습니다. 새 비밀번호로 로그인하고 새로운 복구코드를 발급해 주세요.');
    } catch (RecoveryProblem $ex) {
        $errors=$ex->errors; http_response_code($ex->httpStatus);
        audit('password_recovery','denied',['reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
    }
}
header('Pragma: no-cache'); header('Referrer-Policy: no-referrer');
page_header('비밀번호 복구');
?>
<main id="main" class="login-section container"><section class="login-intro"><span class="eyebrow">RECOVER MY HANEUL</span><h1>보관한 코드로<br>비밀번호를 복구하세요.</h1><p>로그인 중 미리 발급받아 보관한 일회용 복구코드가 필요합니다.</p><div class="info-box"><h2>이용 전 확인</h2><p>일반 회원의 아이디와 복구코드로 새 비밀번호를 설정합니다. 성공하면 코드는 소모되며 이전에 로그인한 기기는 다시 로그인해야 합니다.</p><p>코드를 발급받지 않았거나 분실한 경우 이 화면에서 새 코드를 받을 수 없습니다.</p></div><a class="inline-link" href="/login.php">로그인으로 돌아가기 →</a></section>
<section class="login-card"><p><a class="inline-link" href="/recover-question.php">질문에 답해 비밀번호 찾기 →</a></p><div class="login-card-title"><?=icon('shield',30)?><h2>일회용 코드로 복구</h2><p>아이디와 보관한 복구코드를 입력해 주세요.</p></div>
<?php if($errors):?><div class="form-error" role="alert"><ul><?php foreach($errors as $field=>$message):?><li><a href="#<?=e($field)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<form class="service-form" method="post" action="/recover.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label for="username">아이디</label><input id="username" name="username" type="text" maxlength="50" autocomplete="username" autocapitalize="none" spellcheck="false" required value="<?=e($username)?>">
<label for="recovery_code">복구코드</label><input id="recovery_code" name="recovery_code" type="text" maxlength="128" autocomplete="off" autocapitalize="characters" spellcheck="false" required aria-describedby="recovery-code-hint"><small id="recovery-code-hint">HAP-로 시작하는 전체 코드를 입력해 주세요.</small>
<label for="new_password">새 비밀번호</label><input id="new_password" name="new_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required aria-describedby="new-password-hint"><small id="new-password-hint">공백 없이 영문과 숫자를 포함한 10~72자. 기호도 사용할 수 있습니다.</small>
<label for="new_password_confirmation">새 비밀번호 확인</label><input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required>
<button class="button full-width" type="submit">새 비밀번호 설정</button></form><p class="muted">복구코드와 비밀번호 원문은 이 화면을 다시 열면 표시하지 않습니다.</p></section></main><?php page_footer(); ?>
