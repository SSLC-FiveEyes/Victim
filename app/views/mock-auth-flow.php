<?php
declare(strict_types=1);
$error=''; $notice=$_SESSION['auth_notice']??''; unset($_SESSION['auth_notice']);
$p=$_SESSION['mfa_pending']??null;
$account=mfa_pending_valid($p)?query('SELECT u.*,c.contract_status FROM users u LEFT JOIN companies c ON c.id=u.company_id WHERE u.id=? LIMIT 1',[$p['user_id']])->fetch():false;
$messages=['selection_required'=>'인증 수단과 필수 동의 항목을 확인해 주세요.','identity_format'=>'이름, 생년월일 숫자 8자리, 휴대폰 번호 숫자 10~11자리를 입력해 주세요. 실제 가입 정보와는 대조하지 않습니다.','send_limit'=>'인증 요청 횟수를 초과했습니다. 로그인부터 다시 시작해 주세요.','send_cooldown'=>'재요청은 30초 후 가능합니다. 잠시 후 다시 시도해 주세요.','approval_pending'=>'아직 인증 승인을 기다리고 있습니다. 가상 인증함에서 승인한 후 다시 확인해 주세요.','approval_denied'=>'인증 요청이 거절되었거나 취소되었습니다. 다른 인증 방법을 선택해 다시 진행해 주세요.'];
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    if(!is_string($_POST['csrf']??null) || !hash_equals(csrf_token(),$_POST['csrf'])) { audit('mfa_verify','denied',['reason'=>'csrf_rejected','http_status'=>403]); abort_page(403,'요청을 확인할 수 없습니다','추가 인증 화면을 다시 열어 주세요.'); }
    if(!mock_auth_valid_context($_SESSION,$account?:null,$_POST['challenge_token']??null,time(),session_id())) {
        audit('mfa_verify','denied',['reason'=>'invalid_or_expired','http_status'=>403]);
        http_response_code(403); $error='진행 중인 인증이 없거나 요청이 만료되었습니다. 로그인부터 다시 시작해 주세요.';
    } else {
        try {
            $action=$_POST['action']??'';
            if($action==='choose' && is_string($_POST['route']??null) && in_array($_POST['route'],['phone','easy'],true)) {
                mock_auth_cancel($_SESSION); $_SESSION['mfa_pending']['auth_route']=$_POST['route']; redirect_to('/mfa.php');
            }
            if($action==='cancel') { mock_auth_cancel($_SESSION); unset($_SESSION['mfa_pending']); redirect_to('/login.php'); }
            if($action==='change') { mock_auth_cancel($_SESSION); redirect_to('/mfa.php'); }
            if($action==='request') {
                $result=mock_auth_request($_SESSION,$account,$_POST,time());
            } elseif($action==='send' && ($p['auth_channel']??'')==='sms' && isset($p['sms_hash'])) {
                $result=mock_sms_send($_SESSION,$account,$p['token'],time(),session_id());
            } elseif($action==='verify') {
                $result=mfa_verify_attempt($_SESSION,$account,$p['token'],$_POST['otp']??null,'','',time(),session_id());
                if($result['ok']) {
                    session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
                    mfa_mark_verified($_SESSION,$account,time()); unset($GLOBALS['app_user']); user();
                    audit('mfa_verify','success',['reason'=>'verified','http_status'=>303]); audit('login','success',['http_status'=>303]);
                    $next=safe_login_return($_SESSION['login_return_to']??null); unset($_SESSION['login_return_to']); redirect_to($next??home_for($account));
                }
            } else { $result=['ok'=>false,'reason'=>'selection_required']; }
            $event=$action==='verify'?'mfa_verify':'mfa_mock_request';
            audit($event,$result['ok']?'success':($result['reason']==='approval_pending'?'pending':'denied'),['object_type'=>'user','object_id'=>$p['user_id'],'reason'=>$result['reason'],'http_status'=>$result['ok']?303:($result['reason']==='approval_pending'?200:403)]);
            if($result['ok']) { $_SESSION['auth_notice']='인증 요청을 보냈습니다. 가상 인증함에서 확인해 주세요.'; redirect_to('/mfa.php'); }
            http_response_code($result['reason']==='approval_pending'?200:403);
            $error=$messages[$result['reason']]??'인증을 완료하지 못했습니다. 최신 인증번호와 남은 시간을 확인해 주세요.';
        } catch(Throwable $ex) { http_response_code(503); $error='인증 요청을 처리할 수 없습니다. 잠시 후 다시 시도해 주세요.'; audit('mfa_mock_request','denied',['reason'=>'delivery_unavailable','http_status'=>503]); }
    }
}
$p=$_SESSION['mfa_pending']??null;
$valid=mfa_pending_valid($p) && time()<$p['expires_at'] && $p['attempts']<5;
$route=$p['auth_route']??''; $requested=isset($p['sms_hash'])||isset($p['app_request']);
$step=$requested?3:($route?2:1);
function mock_flow_hidden(array $p): void { ?><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="challenge_token" value="<?=e($p['token'])?>"><?php }
page_header('본인인증');
?>
<link rel="stylesheet" href="/assets/css/mock-auth.css">
<script src="/assets/js/mock-auth.js" defer></script>
<main id="main" class="auth-shell">
<div class="auth-heading"><div><span class="auth-eyebrow">HANEUL AIRPORT · IDENTITY</span><h1>본인인증</h1><p>이용하실 인증 방법을 선택해 주세요.</p></div><span class="auth-demo">실습용 모의 인증</span></div>
<section class="auth-card" aria-label="본인인증 진행">
<ol class="auth-steps" aria-label="인증 단계"><?php foreach([1=>'방법 선택',2=>'정보 입력',3=>'인증 확인'] as $n=>$label):?><li class="<?=$n===$step?'active':''?>" <?=$n===$step?'aria-current="step"':''?>><span><?=$n?></span><?=$label?></li><?php endforeach;?></ol>
<div class="auth-body">
<?php if($error):?><div class="auth-alert" role="alert"><?=e($error)?></div><?php endif;?>
<?php if($notice):?><div class="auth-notice" role="status"><?=e($notice)?></div><?php endif;?>
<?php if(!$valid):?><h2>인증 시간이 만료되었어요</h2><p>로그인부터 다시 시작해 주세요.</p><a class="auth-primary" href="/login.php">로그인 다시 시작</a>
<?php elseif(!$route):?>
<h2>어떤 방법으로 인증할까요?</h2><p class="auth-muted">휴대폰 또는 자주 사용하는 앱으로 인증을 진행하세요.</p>
<form method="post" class="auth-methods"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="choose">
<button class="auth-method" name="route" value="phone"><span class="auth-method-icon">휴대폰</span><strong>휴대폰 인증</strong><span>문자(SMS) 또는 PASS로 인증</span><span class="auth-method-bottom">통신사 선택 후 진행 <b>→</b></span></button>
<button class="auth-method" name="route" value="easy"><span class="auth-method-icon easy">간편</span><strong>간편인증</strong><span>카카오톡 · 네이버 · 토스 등</span><span class="auth-method-bottom">이용 중인 앱으로 진행 <b>→</b></span></button></form>
<?php elseif(!$requested):?>
<h2><?=$route==='phone'?'휴대폰으로 인증하기':'간편인증으로 인증하기'?></h2><p class="auth-muted"><?=$route==='phone'?'통신사와 인증 방법을 선택한 뒤 정보를 입력해 주세요.':'인증에 사용할 앱을 선택한 뒤 정보를 입력해 주세요.'?></p>
<form method="post" id="auth-details"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="request">
<div class="auth-detail-grid"><div class="auth-options">
<?php if($route==='phone'):?><fieldset><legend>이용 중인 통신사</legend><div class="auth-carriers"><?php foreach(mock_auth_carriers() as $key=>$label):?><label class="auth-option"><input type="radio" name="carrier" value="<?=e($key)?>" required <?=($_POST['carrier']??'')===$key?'checked':''?>><span class="carrier-name <?=e($key)?>"><?=e($label)?></span></label><?php endforeach;?></div></fieldset>
<fieldset><legend>인증 방법</legend><div class="auth-channels"><label class="auth-option channel"><input type="radio" name="channel" value="sms" required <?=($_POST['channel']??'sms')==='sms'?'checked':''?>><span><strong>문자(SMS) 인증</strong><small>전달된 6자리 번호를 입력해요</small></span><span class="channel-mark">SMS</span></label><label class="auth-option channel"><input type="radio" name="channel" value="pass" <?=($_POST['channel']??'')==='pass'?'checked':''?>><span><strong>PASS 인증</strong><small>가상 인증함에서 요청을 승인해요</small></span><span class="channel-mark pass">PASS</span></label></div></fieldset>
<?php else:?><fieldset><legend>인증 앱 선택</legend><div class="auth-apps"><?php foreach(mock_auth_apps() as $key=>[$label,$mark,$color]):?><label class="auth-app auth-option"><input type="radio" name="provider" value="<?=e($key)?>" required <?=($_POST['provider']??'')===$key?'checked':''?>><span class="app-icon <?=e($color)?>"><?=e($mark)?></span><span><?=e($label)?></span></label><?php endforeach;?></div></fieldset><?php endif;?>
</div><div class="auth-person"><h3>본인 정보 입력</h3><p class="auth-muted auth-small">임의의 시험 정보를 입력하세요. 실제 가입 정보와 대조하지 않습니다.</p>
<label for="person_name">이름</label><input id="person_name" name="person_name" autocomplete="off" placeholder="예: 홍길동" maxlength="50" required value="<?=e(is_string($_POST['person_name']??null)?$_POST['person_name']:'')?>">
<label for="birth_date">생년월일</label><input id="birth_date" name="birth_date" inputmode="numeric" autocomplete="off" placeholder="예: 19900101 (8자리)" pattern="[0-9]{8}" maxlength="8" required value="<?=e(is_string($_POST['birth_date']??null)?$_POST['birth_date']:'')?>">
<label for="phone">휴대폰 번호</label><input id="phone" name="phone" type="tel" autocomplete="off" placeholder="예: 01000000000 (숫자만)" pattern="[0-9]{10,11}" maxlength="11" required value="<?=e(is_string($_POST['phone']??null)?$_POST['phone']:'')?>">
<div class="auth-consents"><label class="auth-consent-all"><input type="checkbox" id="agree-all"> 전체 동의</label><div><label><input type="checkbox" name="consent_service" value="1" required <?=($_POST['consent_service']??'')==='1'?'checked':''?>> [필수] 모의 인증 이용 동의</label><details><summary>내용 보기</summary><p>실습용 인증 절차이며 실제 본인확인·전자서명 효력이 없습니다. 입력한 번호로 문자를 발송하거나 앱을 호출하지 않습니다.</p></details></div><div><label><input type="checkbox" name="consent_data" value="1" required <?=($_POST['consent_data']??'')==='1'?'checked':''?>> [필수] 시험 정보 임시 사용 동의</label><details><summary>내용 보기</summary><p>입력 정보는 인증 진행 중 세션에서만 사용하며 완료·인증 방법 변경 시 제거됩니다. 실제 개인정보 대신 가상 정보를 입력하세요.</p></details></div></div>
<button class="auth-primary" type="submit" data-expirable>인증 요청</button></div></div></form>
<?php else:
$channel=$p['auth_channel']; $label=$channel==='sms'?'문자(SMS)':($channel==='pass'?'PASS':mock_auth_apps()[$p['auth_provider']][0]);
$phone=$p['demo_identity']['phone']??'';
?>
<div class="auth-wait"><span class="auth-wait-icon"><?=$channel==='sms'?'SMS':'승인'?></span><h2><?=e($label)?> 인증을 요청했어요</h2><p><?=e($p['demo_identity']['name']??'시험 이용자')?> 님 · <?=e(substr($phone,0,3).'–****–'.substr($phone,-4))?></p>
<p class="auth-muted"><?=$channel==='sms'?'가상 인증함에 도착한 6자리 번호를 입력해 주세요.':'가상 인증함에서 선택한 앱의 요청을 승인한 뒤 아래 버튼을 눌러 주세요.'?></p>
<?php if($channel==='sms'):?><form method="post" class="auth-code-form"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="verify"><label for="otp">인증번호</label><input id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" placeholder="숫자 6자리" pattern="[0-9]{6}" maxlength="6" required><button class="auth-primary" data-expirable>인증 확인</button></form>
<form method="post"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="send"><button class="auth-text-button" data-expirable data-resend-at="<?=($p['sms_sent_at']+30)*1000?>">인증번호 재전송</button></form>
<?php else:?><p class="auth-wait-status">요청 <?=e(substr($p['app_request'],0,8))?> · 승인 결과 확인 대기</p><form method="post"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="verify"><button class="auth-primary" data-expirable>앱에서 인증했어요 · 완료 확인</button></form><?php endif;?></div>
<?php endif;?>
<?php if($valid):?><div class="auth-bottom"><span>남은 시간 <strong id="auth-timer" data-expires="<?=$p['expires_at']*1000?>"><?=gmdate('i:s',max(0,$p['expires_at']-time()))?></strong></span><?php if($route):?><form method="post"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="change"><button class="auth-text-button">다른 인증 방법 선택</button></form><?php endif;?></div><p id="auth-expired" role="status" hidden>인증 시간이 만료되었습니다. <a href="/login.php">로그인 다시 시작</a></p><?php endif;?>
</div><div class="auth-footnote">실제 문자·앱 알림은 발송되지 않습니다. 통신사 및 앱 이름은 모의 인증 수단을 구분하기 위한 표시입니다.</div></section><div class="auth-exit"><?php if($valid):?><form method="post"><?php mock_flow_hidden($p);?><input type="hidden" name="action" value="cancel"><button class="auth-text-button">인증 취소 · 로그인으로 돌아가기</button></form><?php else:?><a href="/login.php">로그인으로 돌아가기</a><?php endif;?></div></main>
<?php page_footer(); ?>
