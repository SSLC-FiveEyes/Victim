<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
$password=getenv('MOCK_SMS_OPERATOR_PASSWORD');
if(!$password || strlen($password)<16) { http_response_code(503); exit('가상 문자함 설정이 필요합니다.'); }
if(!hash_equals('operator',$_SERVER['PHP_AUTH_USER']??'') || !hash_equals($password,$_SERVER['PHP_AUTH_PW']??'')) {
    header('WWW-Authenticate: Basic realm="Local mock SMS operator", charset="UTF-8"');
    http_response_code(401); exit('운영자 전용 가상 문자함입니다. 별도로 안내된 시험용 계정으로 열어 주세요.');
}
require_once getenv('MOCK_APPROVAL_STORE_FILE') ?: dirname(__DIR__,2).'/app/auth/mock-approval-store.php';
if(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH)!=='/') { http_response_code(404); exit; }
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    $id=$_POST['id']??null; $decision=$_POST['decision']??null; $csrf=$_POST['csrf']??null;
    if(!is_string($id) || !is_string($csrf) || !hash_equals(hash_hmac('sha256','approval:'.$id,$password),$csrf)
        || !is_string($decision) || !in_array($decision,['approved','rejected'],true)) { http_response_code(403); exit('요청을 확인할 수 없습니다.'); }
    $ok=mock_approval_update('/messages',$id,function(&$r) use($decision) {
        if(($r['kind']??'')!=='approval' || ($r['status']??'')!=='pending' || ($r['expires_at']??0)<=time()) { return false; }
        $r['status']=$decision; $r['decided_at']=time(); return true;
    });
    if(!$ok) { http_response_code(409); exit('이미 처리되었거나 만료된 요청입니다. 문자함을 새로고침해 주세요.'); }
    header('Location: /',true,303); exit;
}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET') { http_response_code(405); exit; }
header('Refresh: 5');
date_default_timezone_set('Asia/Seoul');
function esc(mixed $s): string { return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$messages=[];
foreach(glob('/messages/*.json')?:[] as $file) {
    $m=json_decode(file_get_contents($file)?:'',true);
    if(is_array($m) && isset($m['account'],$m['sent_at'],$m['expires_at']) && $m['expires_at']>time() && !in_array($m['status']??'',['cancelled','consumed'],true)) { $messages[]=$m; }
}
usort($messages,fn($a,$b)=>$b['sent_at']<=>$a['sent_at']);
?>
<!doctype html><html lang="ko"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>가상 인증함 · 하늘공항공사</title>
<style>*{box-sizing:border-box}body{margin:0;background:#f4f5f8;color:#24262c;font-family:system-ui,sans-serif}main{max-width:680px;margin:64px auto;padding:24px}.brand{color:#9e1238;font-weight:800;letter-spacing:.04em}h1{font-size:36px;margin:16px 0}p{line-height:1.7}.note{padding:16px;border-left:4px solid #a51239;background:#fff}article{background:white;padding:26px;border:1px solid #dfe1e7;border-radius:16px;margin:20px 0;box-shadow:0 6px 20px #18223806}.meta{color:#666;font-size:14px}.code{font-size:40px;letter-spacing:10px;font-weight:800;color:#961337;margin:20px 0}.empty{padding:44px 24px;text-align:center}a{color:#961337}footer{font-size:13px;color:#666}button{border:0;border-radius:8px;padding:13px 25px;background:#9e163d;color:white;font:inherit;font-weight:700;cursor:pointer}.reject{background:#edf0f4;color:#596476}.decision{padding:14px;background:#f0f6f3;border-radius:8px;color:#35674b}</style>
<main><div class="brand">HANEUL · LOCAL DEMO</div><h1>가상 인증함</h1><p>문자 인증번호와 PASS·간편인증 요청을 확인하세요.<br>운영자용 화면 · 5초마다 자동으로 새로고침됩니다.</p><div class="note">실습용 문자함입니다. 실제 전화번호·통신사·인증 앱과 연결되지 않습니다.</div>
<?php if(!$messages):?><article class="empty"><h2>도착한 인증 요청이 없습니다</h2><p>시험 홈페이지에서 로그인한 뒤<br><strong>인증 요청</strong>를 눌러 주세요.</p></article><?php endif;?>
<?php foreach(array_slice($messages,0,20) as $m):?><article><div class="meta"><?=esc($m['label']??('문자(SMS) · '.($m['carrier']??'')))?> · <?=esc(date('H:i:s',$m['sent_at']))?></div><h2><?=esc($m['account'])?> 님의 로그인 인증</h2>
<?php if(($m['kind']??'')==='approval'):?>
<p>하늘공항공사에서 <?=esc($m['label'])?> 인증을 요청했습니다.</p>
<?php if($m['status']==='pending'):?><form method="post"><input type="hidden" name="id" value="<?=esc($m['id'])?>"><input type="hidden" name="csrf" value="<?=esc(hash_hmac('sha256','approval:'.$m['id'],$password))?>"><button name="decision" value="approved">인증 승인</button> <button class="reject" name="decision" value="rejected">거절</button></form>
<?php else:?><p class="decision"><?=$m['status']==='approved'?'승인 완료 · 홈페이지에서 완료 확인을 눌러 주세요.':'거절 완료 · 홈페이지에서 다른 인증 방법을 선택해 주세요.'?></p><?php endif;?>
<?php else:?><p>요청하신 인증번호입니다.</p><div class="code"><?=esc($m['code']??'')?></div><?php endif;?>
<p class="meta"><?=esc(date('H:i:s',$m['expires_at']))?>까지 유효 · 요청 <?=esc(substr($m['id'],0,8))?><br>인증 완료 또는 만료된 요청은 목록에서 사라집니다.</p></article><?php endforeach;?>
<p><a href="/">지금 새로고침</a></p><footer>이 화면과 운영자 접속 정보는 공격자에게 제공하지 않습니다. 실제 휴대전화 소유 확인을 검증하는 서비스는 아닙니다.</footer></main></html>
