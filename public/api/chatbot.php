<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/bootstrap.php';
require_once APP_ROOT.'/app/chatbot.php';
header('Content-Type: application/json; charset=utf-8');
$mode=getenv('AIRPORT_CHATBOT_MODE') ?: 'mock';
if (!in_array($mode,['mock','claude','ollama'],true)) { $mode='claude'; }
$publicMode=$mode==='mock'?'mock':'live';
$reply=static function(int $http,array $data): never { http_response_code($http); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE); exit; };
$fail=static function(int $http,string $error,string $answer) use ($reply,$publicMode): never {
    audit('chatbot_request','denied',['reason'=>$error,'http_status'=>$http]);
    $reply($http,['error'=>$error,'answer'=>$answer,'sources'=>[],'mode'=>$publicMode]);
};
if (($_SERVER['REQUEST_METHOD']??'')!=='POST') { header('Allow: POST'); $fail(405,'method','질문을 다시 보내 주세요.'); }
if (!preg_match('~\Aapplication/json(?:\s*;|\z)~i',$_SERVER['CONTENT_TYPE']??'')) { $fail(415,'content_type','질문을 다시 보내 주세요.'); }
$origin=$_SERVER['HTTP_ORIGIN']??'';
if ($origin!=='') {
    $scheme=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')?'https':'http';
    $expected=parse_url($scheme.'://'.($_SERVER['HTTP_HOST']??'')); $actual=parse_url($origin);
    $valid=is_array($actual) && is_array($expected) && isset($actual['scheme'],$actual['host'],$expected['host'])
        && !isset($actual['user']) && !isset($actual['pass']) && !isset($actual['path']) && !isset($actual['query']) && !isset($actual['fragment'])
        && strcasecmp($actual['scheme'],$scheme)===0 && strcasecmp($actual['host'],$expected['host'])===0
        && ($actual['port']??($scheme==='https'?443:80))===($expected['port']??($scheme==='https'?443:80));
    if (!$valid) { $fail(403,'origin','요청을 확인할 수 없습니다.'); }
}
if ((int)($_SERVER['CONTENT_LENGTH']??0)>8192) { $fail(413,'too_large','질문을 300자 이내로 입력해 주세요.'); }
$stream=fopen('php://input','rb'); $raw=stream_get_contents($stream,8193); fclose($stream);
if ($raw===false || strlen($raw)>8192) { $fail(413,'too_large','질문을 300자 이내로 입력해 주세요.'); }
$data=json_decode($raw,true);
if (!is_array($data) || !is_string($data['message']??null) || !mb_check_encoding($data['message'],'UTF-8')) { $fail(400,'invalid_request','질문 내용을 확인해 주세요.'); }
$message=trim($data['message']);
if ($message==='' || mb_strlen($message)>300) { $fail(422,'invalid_message','질문을 1자 이상 300자 이내로 입력해 주세요.'); }
if (!chatbot_rate_limit($_SERVER['REMOTE_ADDR']??'unknown')) { header('Retry-After: 60'); $fail(429,'rate_limit','요청이 많습니다. 잠시 후 다시 이용해 주세요.'); }
try {
    $items=chatbot_search($message);
    if (!$items) { audit('chatbot_request','success',['reason'=>'no_results']); $reply(200,['answer'=>'관련 안내를 찾지 못했습니다. 다른 표현으로 질문하거나 통합검색과 고객 문의를 이용해 주세요.','sources'=>[['title'=>'통합검색','url'=>'/search.php'],['title'=>'고객 문의','url'=>'/customer/']],'mode'=>$publicMode,'status'=>'no_results']); }
    $sources=array_map(static fn($item)=>['title'=>$item['title'],'url'=>$item['url']],$items);
    if ($mode==='mock') { $answer="관련 안내를 찾았습니다.\n\n".$items[0]['excerpt']."\n\n자세한 내용은 아래 안내에서 확인해 주세요."; }
    elseif ($mode==='ollama') { $answer=chatbot_ollama($message,$items); }
    else { $answer=chatbot_claude($message,$items); }
    if (!$answer) { audit('chatbot_request','failure',['reason'=>'provider_unavailable']); $reply(200,['answer'=>'답변 서비스를 일시적으로 이용할 수 없습니다. 아래 관련 안내를 확인하거나 고객 문의를 이용해 주세요.','sources'=>$sources,'mode'=>$publicMode,'status'=>'unavailable']); }
    audit('chatbot_request','success',['reason'=>$mode]);
    $reply(200,['answer'=>$answer,'sources'=>$sources,'mode'=>$publicMode,'status'=>'ok']);
} catch (Throwable $error) {
    // Deliberately do not log exception contents: provider and input data may be sensitive.
    audit('chatbot_request','failure',['reason'=>'internal_error','http_status'=>500]);
    $reply(500,['error'=>'unavailable','answer'=>'안내를 불러오지 못했습니다. 잠시 후 다시 시도하거나 고객 문의를 이용해 주세요.','sources'=>[['title'=>'고객 문의','url'=>'/customer/']],'mode'=>$publicMode,'status'=>'unavailable']);
}
