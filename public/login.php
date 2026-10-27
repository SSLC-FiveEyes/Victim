<?php
require_once dirname(__DIR__).'/app/views/layout.php';
start_app_session();
if(user()) { redirect_to(home_for(user())); }
$error='';
if($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    $username=limited_text($_POST['username']??'',50); $password=(string)($_POST['password']??'');
    $stmt=query('SELECT u.*,c.contract_status FROM users u LEFT JOIN companies c ON c.id=u.company_id WHERE u.username=? LIMIT 1',[$username]); $u=$stmt->fetch();
    $allowed=$u && $u['account_status']!=='DISABLED' && ($u['role']!=='CONTRACTOR'||$u['contract_status']==='ACTIVE');
    if($allowed && password_verify($password,$u['password_hash'])) {
        session_regenerate_id(true); $_SESSION['user_id']=(int)$u['id']; unset($GLOBALS['app_user']); user();
        audit('login','success',['http_status'=>303]); redirect_to(home_for($u));
    }
    audit('login','failure',['username'=>$username,'reason'=>'invalid_credentials_or_account_state','http_status'=>401]);
    http_response_code(401); $error='아이디 또는 비밀번호를 확인해 주세요.';
}
page_header('통합 로그인');
?>
<main id="main" class="login-section container"><section class="login-intro"><span class="eyebrow">WELCOME TO HANEUL</span><h1>여행과 일상,<br>하나로 이어지는 하늘.</h1><p>일반 이용자·협력업체·공사 담당자를 위한<br>나에게 맞는 서비스를 시작하세요.</p><div class="login-benefit"><?=icon('file',28)?><div><strong>문의부터 업무까지 한 곳에서</strong><p>고객 문의 · 작업 보고 · 처리 결과 확인</p></div></div><div class="login-benefit"><?=icon('shield',28)?><div><strong>소속에 맞는 안전한 업무공간</strong><p>이용자·업체·담당 부서별 정보 보호</p></div></div><a class="inline-link" href="/resources.php">처음 이용하시나요? 이용안내 <?=icon('arrow',18)?></a></section><section class="login-card"><div class="login-card-title"><?=icon('user',30)?><h2>통합 로그인</h2><p>발급받은 이용자 또는 업무 계정으로 로그인해 주세요.</p></div><?php if($error):?><div class="form-error" role="alert"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label for="username">아이디</label><input id="username" name="username" maxlength="50" placeholder="아이디를 입력해 주세요" autocomplete="username" required value="<?=e($_POST['username']??'')?>"><label for="password">비밀번호</label><input id="password" type="password" name="password" placeholder="비밀번호를 입력해 주세요" autocomplete="current-password" required><button class="button full-width" type="submit">로그인 <?=icon('arrow',19)?></button></form><div class="login-help"><strong>계정 이용 안내</strong><p>이 실습에서는 미리 발급한 합성 계정을 사용합니다. 일반 이용자는 문의내역으로, 직원·협력업체는 업무공간으로 이동합니다.</p></div></section></main><?php page_footer(); ?>
