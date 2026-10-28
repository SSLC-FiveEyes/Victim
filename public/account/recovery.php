<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/recovery.php';
$u=login_required();
if ($u['role']!=='VISITOR') { audit('recovery_issue','denied',['reason'=>'visitor_only','http_status'=>403]); abort_page(403,'일반 회원 전용 화면입니다','업무 계정은 담당자를 통해 관리해 주세요.'); }
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','복구코드 관리 화면의 양식을 이용해 주세요.'); }
$errors=[]; $issuedCode=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    try {
        $issuedCode=recovery_issue($u,$_POST);
        audit('recovery_issue','success',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>'current_password_verified','http_status'=>200]);
        session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
    } catch (RecoveryProblem $ex) {
        $errors=$ex->errors; http_response_code($ex->httpStatus);
        audit('recovery_issue','denied',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
    }
}
$status=recovery_status($u);
header('Pragma: no-cache'); header('Referrer-Policy: no-referrer');
page_header('복구코드 관리','customer'); sub_hero('복구코드 관리','비밀번호를 잊었을 때 사용할 일회용 코드를 미리 준비하세요.','내 정보');
?>
<main id="main" class="container content-section"><nav class="section-links" aria-label="나의 서비스"><a href="/account/">나의 이용내역</a><a href="/account/profile.php">내 정보</a><a class="selected" aria-current="page" href="/account/recovery.php">복구코드 관리</a></nav>
<?php if($issuedCode):?><section class="panel service-form-panel" aria-labelledby="issued-code-heading"><h2 id="issued-code-heading">새 복구코드를 발급했습니다</h2><p>원문은 지금 한 번만 표시합니다. 아래 코드를 별도로 보관한 뒤 화면을 닫아 주세요.</p><label for="issued_code">보관할 일회용 복구코드</label><textarea id="issued_code" class="recovery-code" rows="3" readonly spellcheck="false" autocomplete="off"><?=e($issuedCode)?></textarea><p>다음 방문에는 이 코드를 다시 보여주지 않습니다. 재발급하면 이전 코드는 사용할 수 없습니다.</p></section><?php endif;?>
<section class="panel service-form-panel"><h2>내 코드 상태</h2><p><?php switch($status['state']): case 'active':?>사용할 수 있는 복구코드가 있습니다.<?php break; case 'used':?>이전에 발급한 코드를 이미 사용했습니다. 새 코드를 발급해 보관해 주세요.<?php break; case 'outdated':?>비밀번호 변경으로 이전 코드를 사용할 수 없습니다. 새 코드를 발급해 주세요.<?php break; default:?>아직 복구코드를 발급하지 않았습니다.<?php endswitch;?></p><?php if(isset($status['issued_at'])):?><p class="muted">최근 발급일 <?=e($status['issued_at'])?></p><?php endif;?></section>
<section class="panel service-form-panel"><h2><?=$status['state']==='none'?'복구코드 발급':'복구코드 재발급'?></h2><p>현재 비밀번호를 확인한 뒤 새 일회용 코드를 발급합니다. 이메일이나 연락처로 전송하지 않습니다.</p>
<?php if($errors):?><div class="form-error" role="alert"><?php foreach($errors as $message):?><p><?=e($message)?></p><?php endforeach;?></div><?php endif;?>
<form class="service-form" method="post" action="/account/recovery.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><label for="current_password">현재 비밀번호</label><input id="current_password" name="current_password" type="password" maxlength="1024" autocomplete="current-password" required><button class="button" type="submit"><?=$status['state']==='none'?'복구코드 발급':'새 코드로 재발급'?></button></form>
<p class="muted">복구코드는 한 번 사용하면 소모됩니다. 비밀번호를 변경하거나 복구한 후에는 새 코드를 발급해 주세요.</p></section>
<section class="info-box"><h2>복구코드 사용 안내</h2><p>비밀번호를 잊으면 로그인 화면의 비밀번호 복구에서 아이디와 보관한 코드를 입력합니다. 코드가 없거나 분실했다면 자동 복구를 진행할 수 없습니다.</p><a class="button button-outline" href="/account/profile.php">내 정보로 돌아가기</a></section>
</main><?php page_footer(); ?>
