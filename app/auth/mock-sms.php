<?php
declare(strict_types=1);
// Local training transport only: no telephone provider and no real possession factor.
function mfa_method(): string {
    $method=getenv('AIRPORT_MFA_METHOD') ?: 'totp';
    if(!in_array($method,['totp','mock-sms'],true)) { throw new RuntimeException('Invalid MFA method'); }
    return $method;
}
function mock_sms_directory(): string {
    $path=getenv('AIRPORT_MOCK_SMS_DIR') ?: dirname(__DIR__,2).'/storage/mock-sms';
    $real=realpath($path); $public=realpath(dirname(__DIR__,2).'/public');
    if(!$real || !is_dir($real) || !is_writable($real) || ($public && ($real===$public || str_starts_with($real,$public.'/')))) {
        throw new RuntimeException('Mock SMS store unavailable');
    }
    return $real;
}
function mock_sms_send(array &$session,?array $account,mixed $token,int $now,string $sessionId): array {
    if(mfa_method()!=='mock-sms') { throw new RuntimeException('Mock SMS disabled'); }
    $p=$session['mfa_pending']??null;
    if(isset($p['auth_channel']) && $p['auth_channel']!=='sms') { return ['ok'=>false,'reason'=>'wrong_channel']; }
    if(!mfa_pending_valid($p) || $now<$p['issued_at'] || $now>=$p['expires_at'] || $p['attempts']>=5
        || !hash_equals($p['session_binding'],hash('sha256',$sessionId))
        || !mfa_account_allowed($account) || (int)$account['id']!==$p['user_id']
        || !hash_equals($p['credential_stamp'],hash('sha256',$account['password_hash']))
        || !is_string($token) || !hash_equals($p['token'],$token)) { return ['ok'=>false,'reason'=>'invalid_or_expired']; }
    if(($p['sms_sends']??0)>=3) { return ['ok'=>false,'reason'=>'send_limit']; }
    if(isset($p['sms_sent_at']) && $now-$p['sms_sent_at']<30) { return ['ok'=>false,'reason'=>'send_cooldown']; }
    do { $code=str_pad((string)random_int(0,999999),6,'0',STR_PAD_LEFT); }
    while(isset($p['sms_hash']) && hash_equals($p['sms_hash'],hash('sha256',$p['token'].':'.$code)));
    $directory=mock_sms_directory();
    // The inbox contains synthetic messages, deliberately outside the target document root.
    $record=['id'=>substr(hash('sha256',$p['token']),0,12),'account'=>(string)$account['username'],
        'carrier'=>mock_auth_carriers()[$p['auth_carrier']??'']??'', 'code'=>$code,'sent_at'=>$now,'expires_at'=>$p['expires_at']];
    $temporary=tempnam($directory,'.delivery-');
    if(!$temporary) { throw new RuntimeException('Mock SMS delivery failed'); }
    try {
        if(!chmod($temporary,0600) || file_put_contents($temporary,json_encode($record,JSON_THROW_ON_ERROR))===false
            || !rename($temporary,$directory.'/'.hash('sha256',$p['token']).'.json')) { throw new RuntimeException('Mock SMS delivery failed'); }
    } finally { if(is_file($temporary)) { unlink($temporary); } }
    $session['mfa_pending']['sms_hash']=hash('sha256',$p['token'].':'.$code);
    $session['mfa_pending']['sms_sent_at']=$now;
    $session['mfa_pending']['sms_sends']=($p['sms_sends']??0)+1;
    return ['ok'=>true,'reason'=>'mock_delivered'];
}
function mock_sms_remove(string $token): void {
    $file=mock_sms_directory().'/'.hash('sha256',$token).'.json';
    if(is_file($file) && !unlink($file)) { throw new RuntimeException('Mock SMS cleanup failed'); }
}
