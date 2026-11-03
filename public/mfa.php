<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/mfa.php';
start_app_session();
if(!mfa_enabled()) { redirect_to('/login.php'); }
$method=$_SERVER['REQUEST_METHOD']??'GET';
if(!in_array($method,['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','로그인 화면에서 다시 시작해 주세요.'); }
$current=user();
if($method==='GET' && $current) { redirect_to(home_for($current)); }
if(mfa_method()==='mock-sms') { require APP_ROOT.'/app/views/mock-auth-flow.php'; exit; }
$error='';
$isSms=mfa_method()==='mock-sms';
$notice=$_SESSION['sms_notice']??''; unset($_SESSION['sms_notice']);
if($method==='POST') {
    if(!is_string($_POST['csrf']??null) || !hash_equals(csrf_token(),$_POST['csrf'])) {
        audit('mfa_verify','denied',['reason'=>'csrf_rejected','http_status'=>403]);
        abort_page(403,'요청을 확인할 수 없습니다','추가 인증 화면을 다시 열어 주세요.');
    }
    $pending=$_SESSION['mfa_pending']??null;
    $account=is_array($pending)?query('SELECT u.*,c.contract_status FROM users u LEFT JOIN companies c ON c.id=u.company_id WHERE u.id=? LIMIT 1',[(int)$pending['user_id']])->fetch():false;
    $subjectId=is_array($pending)?(int)$pending['user_id']:null;
    if($isSms && ($_POST['action']??'')==='send') {
        try { $delivery=mock_sms_send($_SESSION,$account?:null,$_POST['challenge_token']??null,time(),session_id()); }
        catch(Throwable $ex) { $delivery=['ok'=>false,'reason'=>'delivery_unavailable']; }
        audit('mfa_sms_send',$delivery['ok']?'success':'denied',['object_type'=>'user','object_id'=>$subjectId,'reason'=>$delivery['reason'],'http_status'=>$delivery['ok']?303:403]);
        $_SESSION['sms_notice']=$delivery['ok']?'가상 문자함으로 인증번호를 보냈습니다. 재발급하면 이전 번호는 사용할 수 없습니다.':'발급하지 못했습니다. 재발급은 30초 간격으로 최대 3회 가능합니다. 만료된 경우 로그인부터 다시 시작해 주세요.';
        redirect_to('/mfa.php');
    }
    try {
        $secret=(!$isSms && $account)?mfa_secret_for((int)$account['id']):'';
        $result=mfa_verify_attempt($_SESSION,$account?:null,$_POST['challenge_token']??null,$_POST['otp']??null,$secret,mfa_replay_directory(),time(),session_id());
    } catch(Throwable $ex) {
        // Fail closed on missing enrollment, corrupt replay state or storage failure.
        unset($_SESSION['mfa_pending']);
        audit('mfa_verify','denied',['object_type'=>'user','object_id'=>$subjectId,'reason'=>'configuration_unavailable','http_status'=>503]);
        abort_page(503,'추가 인증을 완료할 수 없습니다','로그인을 다시 시작하거나 관리자에게 문의해 주세요.');
    }
    if($result['ok']) {
        session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
        mfa_mark_verified($_SESSION,$account,time()); unset($GLOBALS['app_user']); user();
        audit('mfa_verify','success',['reason'=>'verified','http_status'=>303]);
        audit('login','success',['http_status'=>303]);
        $next=safe_login_return($_SESSION['login_return_to']??null); unset($_SESSION['login_return_to']);
        redirect_to($next??home_for($account));
    }
    http_response_code(403);
    audit('mfa_verify','denied',['object_type'=>'user','object_id'=>$subjectId,'reason'=>$result['reason'],'http_status'=>403]);
    $error=$isSms?'인증번호가 올바르지 않거나 만료되었습니다. 가상 문자함의 최신 번호를 확인해 주세요.':'인증을 완료하지 못했습니다. 인증 앱의 현재 코드를 확인하거나 로그인을 다시 시작해 주세요.';
}
$pending=$_SESSION['mfa_pending']??null;
page_header($isSms?'문자 인증':'추가 인증');
?>
<main id="main" class="container content-section"><section class="panel service-form-panel"><h1><?=$isSms?'문자 인증':'추가 인증'?></h1>
<?php if($isSms):?><p>비밀번호 확인이 완료되었습니다. 인증번호를 받고 가상 문자함에서 확인해 주세요.</p><p><strong>실습용 가상 문자</strong> · 실제 휴대전화로는 문자를 보내지 않습니다.</p>
<?php else:?><p>등록한 인증 앱에서 표시되는 6자리 코드를 입력해 주세요.</p><?php endif;?>
<?php if($notice):?><div role="status"><?=e($notice)?></div><?php endif;?>
<?php if($error):?><div class="form-error" role="alert"><?=e($error)?></div><?php endif;?>
<?php if(is_array($pending) && time()<$pending['expires_at']):?>
<?php if($isSms):?>
<p>시험 수신함 · 계정별 가상 번호 / 인증 유효 시간: <?=e(date('H:i:s',$pending['expires_at']))?>까지</p>
<form method="post" action="/mfa.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="challenge_token" value="<?=e($pending['token'])?>"><input type="hidden" name="action" value="send"><button class="button button-outline" type="submit"><?=isset($pending['sms_sent_at'])?'인증번호 다시 받기':'인증번호 받기'?></button></form>
<p>별도로 연 운영자용 가상 문자함에서 최신 6자리 번호를 확인하세요.</p>
<?php endif;?>
<form class="service-form" method="post" action="/mfa.php">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="challenge_token" value="<?=e($pending['token'])?>">
<label for="otp">인증 코드</label><input id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="one-time-code" placeholder="숫자 6자리" title="숫자 6자리를 입력해 주세요" required>
<button class="button" type="submit">인증 완료</button></form>
<?php else:?><p>진행 중인 인증이 없거나 만료되었습니다. 로그인부터 다시 시작해 주세요.</p><?php endif;?>
<p><a href="/login.php">로그인 다시 시작</a></p></section></main>
<?php page_footer(); ?>
