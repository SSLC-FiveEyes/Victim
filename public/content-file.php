<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/public_content.php';
$id = (int)($_GET['id'] ?? 0);
$file = query('SELECT f.*,c.is_published FROM public_content_files f JOIN public_content c ON c.id=f.content_id WHERE f.id=?',[$id])->fetch();
if (!$file || (!$file['is_published'] && !can_manage_public_content(user()))) {
    audit('public_content_download','denied',['object_type'=>'public_file','object_id'=>$id,'http_status'=>404]);
    abort_page(404,'자료를 찾을 수 없습니다','공개자료 목록에서 다시 확인해 주세요.');
}
$stored = $file['stored_filename'];
if ($stored !== basename($stored) || !preg_match('/\A[a-zA-Z0-9_.-]+\z/D',$stored)) { abort_page(404,'자료를 찾을 수 없습니다','파일을 확인할 수 없습니다.'); }
$path = APP_ROOT.'/storage/public-content/'.$stored;
if (!is_file($path)) { abort_page(404,'자료를 찾을 수 없습니다','파일을 확인할 수 없습니다.'); }
$name = str_replace(["\r","\n"], '', $file['original_filename']);
$inline = $file['purpose'] === 'cover' && in_array($file['mime_type'], ['image/jpeg','image/png','image/webp'], true);
header('Content-Type: '.$file['mime_type']);
header('Content-Length: '.filesize($path));
header('Content-Disposition: '.($inline?'inline':'attachment').'; filename="download"; filename*=UTF-8\'\''.rawurlencode($name));
audit('public_content_download','success',['object_type'=>'public_file','object_id'=>$id,'bytes'=>(int)$file['file_size'],'http_status'=>200]);
readfile($path);
