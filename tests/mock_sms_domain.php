<?php
declare(strict_types=1);
require_once __DIR__.'/../app/auth/mfa.php';
putenv('AIRPORT_MFA_METHOD=mock-sms');
$dir=sys_get_temp_dir().'/sms-test-'.bin2hex(random_bytes(6)); mkdir($dir,0700);
putenv('AIRPORT_MOCK_SMS_DIR='.$dir);
$checks=0;
function check(bool $ok,string $msg):void { global $checks; if(!$ok) { throw new RuntimeException($msg); } $checks++; }
$a=['id'=>71,'username'=>'synthetic','password_hash'=>'synthetic','account_status'=>'ACTIVE','role'=>'VISITOR'];
$now=1700000000;
function code_for(string $dir,string $token):string { return json_decode(file_get_contents($dir.'/'.hash('sha256',$token).'.json'),true)['code']; }
try {
    $s=[]; $t=mfa_begin($s,$a,$now,'a');
    check(!mock_sms_send($s,$a,$t,$now,'other')['ok'],'cross-session send denied');
    check(!mock_sms_send($s,$a,'bad',$now,'a')['ok'],'bad challenge send denied');
    check(mock_sms_send($s,$a,$t,$now,'a')['ok'],'send'); $old=code_for($dir,$t);
    check(!str_contains(json_encode($s),$old),'session does not hold plaintext code');
    check(!mock_sms_send($s,$a,$t,$now+1,'a')['ok'],'cooldown');
    check(mock_sms_send($s,$a,$t,$now+30,'a')['ok'],'resend'); $code=code_for($dir,$t);
    check(!mfa_verify_attempt($s,$a,$t,$old,'','',$now+31,'a')['ok'],'old code denied');
    $b=[]; $bt=mfa_begin($b,$a,$now,'b'); mock_sms_send($b,$a,$bt,$now,'b');
    check(!mfa_verify_attempt($b,$a,$t,$code,'','',$now+32,'b')['ok'],'cross-session verify denied');
    check(mfa_verify_attempt($s,$a,$t,$code,'','',$now+32,'a')['ok'],'valid code accepted');
    check(!is_file($dir.'/'.hash('sha256',$t).'.json'),'consumed inbox removed');
    check(!mfa_verify_attempt($s,$a,$t,$code,'','',$now+33,'a')['ok'],'replay denied');
    mfa_mark_verified($s,$a,$now+32); check(mfa_session_verified($s,$a,$now+33),'proof accepted');
    putenv('AIRPORT_MFA_METHOD=totp'); check(!mfa_session_verified($s,$a,$now+33),'simulation proof not TOTP proof'); putenv('AIRPORT_MFA_METHOD=mock-sms');
    check(!mfa_verify_attempt($b,$a,$bt,code_for($dir,$bt),'','',$now+300,'b')['ok'],'expiry');
    $s=[]; $t=mfa_begin($s,$a,$now,'a'); mock_sms_send($s,$a,$t,$now,'a'); $code=code_for($dir,$t);
    for($i=0;$i<5;$i++) { mfa_verify_attempt($s,$a,$t,'bad','','',$now,'a'); }
    check(!mfa_verify_attempt($s,$a,$t,$code,'','',$now,'a')['ok'],'attempt limit');
    $s=[]; $t=mfa_begin($s,$a,$now,'a');
    foreach([0,30,60] as $delta) { mock_sms_send($s,$a,$t,$now+$delta,'a'); }
    check(!mock_sms_send($s,$a,$t,$now+90,'a')['ok'],'send limit');
    $disabled=$a; $disabled['account_status']='DISABLED';
    check(!mfa_verify_attempt($s,$disabled,$t,code_for($dir,$t),'','',$now+91,'a')['ok'],'disabled account');
    $s=[]; $t=mfa_begin($s,$a,$now,'a');
    $id=bin2hex(random_bytes(16));
    $s['mfa_pending']['auth_channel']='app'; $s['mfa_pending']['auth_provider']='kakao'; $s['mfa_pending']['app_request']=$id;
    $record=['kind'=>'approval','provider'=>'kakao','token_hash'=>hash('sha256',$t),'expires_at'=>$now+300,'status'=>'pending'];
    $path=$dir.'/app-'.$id.'.json'; file_put_contents($path,json_encode($record));
    check(mfa_verify_attempt($s,$a,$t,null,'','',$now,'a')['reason']==='approval_pending','Pending app not accepted');
    check($s['mfa_pending']['attempts']===0,'Pending approval checks do not exhaust OTP budget');
    $record['status']='approved'; $record['token_hash']=hash('sha256','other'); file_put_contents($path,json_encode($record));
    check(!mfa_verify_attempt($s,$a,$t,null,'','',$now,'a')['ok'],'Approval bound to challenge');
    $record['token_hash']=hash('sha256',$t); $record['provider']='naver'; file_put_contents($path,json_encode($record));
    check(!mfa_verify_attempt($s,$a,$t,null,'','',$now,'a')['ok'],'Approval bound to provider');
    $record['provider']='kakao'; file_put_contents($path,json_encode($record));
    $expired=$s; check(!mfa_verify_attempt($expired,$a,$t,null,'','',$now+300,'a')['ok'],'Expired approved request rejected');
    check(mfa_verify_attempt($s,$a,$t,null,'','',$now,'a')['ok'],'Approved request consumed');
    check(json_decode(file_get_contents($path),true)['status']==='consumed','Consumption persisted atomically');
    check(!mfa_verify_attempt($s,$a,$t,null,'','',$now,'a')['ok'],'Approval cannot replay');
    echo json_encode(['result'=>'passed','checks'=>$checks]).PHP_EOL;
} finally { foreach(glob($dir.'/*') as $f) { unlink($f); } rmdir($dir); }
