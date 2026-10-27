<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') { header('Allow: POST'); abort_page(405,'지원하지 않는 요청입니다','로그아웃 버튼을 이용해 주세요.'); }
check_csrf(); user(); audit('logout','success',['http_status'=>303]);
$_SESSION=[]; $params=session_get_cookie_params();
setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>$params['path'],'secure'=>$params['secure'],'httponly'=>$params['httponly'],'samesite'=>$params['samesite']]);
session_destroy(); header('Location: /',true,303); exit;
