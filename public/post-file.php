<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once APP_ROOT.'/app/post_attachments.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
$file = $id ? query('SELECT f.* FROM public_post_files f JOIN public_posts p ON p.id=f.post_id WHERE f.id=?', [$id])->fetch() : false;
$path = $file ? public_post_file_path($file) : null;
if (!$file || $path === null) {
    audit('public_post_download', 'denied', ['object_type'=>'public_post_file', 'object_id'=>(int)$id, 'http_status'=>404]);
    abort_page(404, '자료를 찾을 수 없습니다', '공개자료 목록에서 다시 확인해 주세요.');
}
$name = str_replace(["\r", "\n"], '', $file['original_filename']);
header('Content-Type: '.$file['mime_type']);
header('Content-Length: '.filesize($path));
header('Content-Disposition: attachment; filename="download.'.($file['mime_type'] === 'application/pdf' ? 'pdf' : 'docx').'"; filename*=UTF-8\'\''.rawurlencode($name));
audit('public_post_download', 'success', ['object_type'=>'public_post_file', 'object_id'=>(int)$id, 'bytes'=>(int)filesize($path), 'http_status'=>200]);
readfile($path);
