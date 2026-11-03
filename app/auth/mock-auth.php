<?php
declare(strict_types=1);
require_once __DIR__.'/mock-approval-store.php';
function mock_auth_apps(): array {
    return ['kakao'=>['카카오톡','TALK','yellow'],'naver'=>['네이버','N','green'],'toss'=>['토스','toss','blue'],'kb'=>['KB국민인증서','KB','yellow'],'shinhan'=>['신한인증서','SOL','blue'],'hana'=>['하나인증서','하나','teal'],'payco'=>['페이코','PAYCO','red'],'samsung'=>['삼성패스','PASS','purple']];
}
function mock_auth_carriers(): array { return ['skt'=>'SKT','kt'=>'KT','lgu'=>'LG U+','mvno'=>'알뜰폰']; }
function mock_auth_valid_context(array $s,?array $a,mixed $token,int $now,string $sid): bool {
    $p=$s['mfa_pending']??null;
    return mfa_pending_valid($p) && $now>=$p['issued_at'] && $now<$p['expires_at'] && $p['attempts']<5
        && hash_equals($p['session_binding'],hash('sha256',$sid)) && mfa_account_allowed($a)
        && (int)$a['id']===$p['user_id'] && hash_equals($p['credential_stamp'],hash('sha256',$a['password_hash']))
        && is_string($token) && hash_equals($p['token'],$token);
}
function mock_auth_cancel(array &$s): void {
    $p=$s['mfa_pending'];
    mock_sms_remove($p['token']);
    if(isset($p['app_request'])) { mock_approval_update(mock_sms_directory(),$p['app_request'],function(&$r) { $r['status']='cancelled'; return true; }); }
    foreach(['auth_route','auth_channel','auth_carrier','auth_provider','sms_hash','app_request','demo_identity'] as $key) { unset($s['mfa_pending'][$key]); }
    // Keep original expiry and attempt/request budgets when switching methods.
    $s['mfa_pending']['token']=bin2hex(random_bytes(32));
}
function mock_auth_request(array &$s,array $a,array $input,int $now): array {
    $p=$s['mfa_pending']; $route=$p['auth_route']??'';
    $channel=$route==='phone'?($input['channel']??''):'app';
    $carrier=$route==='phone'?($input['carrier']??''):'';
    $provider=$route==='easy'?($input['provider']??''):($channel==='pass'?'pass':'sms');
    if(!in_array($route,['phone','easy'],true) || !is_string($channel) || !in_array($channel,['sms','pass','app'],true)
        || !is_string($carrier) || !is_string($provider)
        || ($route==='phone' && (!in_array($channel,['sms','pass'],true) || !isset(mock_auth_carriers()[$carrier])))
        || ($route==='easy' && !isset(mock_auth_apps()[$provider]))
        || ($input['consent_service']??'')!=='1' || ($input['consent_data']??'')!=='1') { return ['ok'=>false,'reason'=>'selection_required']; }
    $name=$input['person_name']??null; $birth=$input['birth_date']??null; $phone=$input['phone']??null;
    if(!is_string($name) || trim($name)==='' || mb_strlen($name)>50 || !is_string($birth) || !preg_match('/^[0-9]{8}$/D',$birth)
        || !is_string($phone) || !preg_match('/^[0-9]{10,11}$/D',$phone)) { return ['ok'=>false,'reason'=>'identity_format']; }
    // Intentionally synthetic: format only, no subscriber/account matching or provider call.
    $s['mfa_pending']['demo_identity']=['name'=>trim($name),'birth'=>$birth,'phone'=>$phone];
    if(isset($p['sms_hash']) || isset($p['app_request'])) { return ['ok'=>false,'reason'=>'already_requested']; }
    $s['mfa_pending']['auth_channel']=$channel;
    $s['mfa_pending']['auth_carrier']=$carrier;
    $s['mfa_pending']['auth_provider']=$provider;
    if($channel==='sms') { return mock_sms_send($s,$a,$p['token'],$now,session_id()); }
    if(($p['sms_sends']??0)>=3) { return ['ok'=>false,'reason'=>'send_limit']; }
    if(isset($p['sms_sent_at']) && $now-$p['sms_sent_at']<30) { return ['ok'=>false,'reason'=>'send_cooldown']; }
    $id=bin2hex(random_bytes(16));
    $label=$channel==='pass'?'PASS · '.mock_auth_carriers()[$carrier]:mock_auth_apps()[$provider][0];
    $record=['id'=>$id,'kind'=>'approval','account'=>$a['username'],'provider'=>$provider,'label'=>$label,
        'token_hash'=>hash('sha256',$p['token']),'sent_at'=>$now,'expires_at'=>$p['expires_at'],'status'=>'pending'];
    $path=mock_sms_directory().'/app-'.$id.'.json';
    $f=fopen($path,'x');
    if(!$f) { throw new RuntimeException('Approval delivery failed'); }
    try {
        if(!chmod($path,0600) || fwrite($f,json_encode($record,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))===false) { throw new RuntimeException('Approval delivery failed'); }
    } finally { fclose($f); }
    $s['mfa_pending']['app_request']=$id;
    $s['mfa_pending']['sms_sends']=($p['sms_sends']??0)+1;
    $s['mfa_pending']['sms_sent_at']=$now;
    return ['ok'=>true,'reason'=>'mock_requested'];
}
function mock_auth_verify_app(array &$s,int $now): array {
    $p=$s['mfa_pending'];
    $result=isset($p['app_request'])?mock_approval_update(mock_sms_directory(),$p['app_request'],function(&$r) use($p,$now) {
        if(($r['expires_at']??0)<=$now || !hash_equals($r['token_hash']??'',hash('sha256',$p['token'])) || ($r['provider']??'')!==($p['auth_provider']??'')) { return 'invalid_or_expired'; }
        if(($r['status']??'')==='approved') { $r['status']='consumed'; return 'verified'; }
        return ($r['status']??'')==='pending'?'approval_pending':'approval_denied';
    }):'invalid_or_used';
    if($result==='verified') { unset($s['mfa_pending']); return ['ok'=>true,'reason'=>'verified']; }
    return ['ok'=>false,'reason'=>$result?:'invalid_or_used'];
}
