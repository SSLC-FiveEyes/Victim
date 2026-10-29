<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/public_content.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); abort_page(405,'지원하지 않는 요청입니다','첨부 관리 화면에서 이용해 주세요.'); }
$u=public_content_admin_required();
check_csrf();
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id || !query('SELECT 1 FROM public_posts WHERE id=?',[$id])->fetchColumn()) { abort_page(404,'자료를 찾을 수 없습니다','게시물 목록에서 다시 확인해 주세요.'); }
$file=$_FILES['attachment'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($file['size'] ?? 0)<=0 || $file['size']>2*1024*1024 || !is_uploaded_file($file['tmp_name'] ?? '')) {
    audit('public_post_upload','denied',['object_type'=>'public_post','object_id'=>$id,'reason'=>'file_size_or_upload','http_status'=>422]);
    abort_page(422,'첨부파일을 확인해 주세요','2MB 이하의 파일을 선택해 주세요.');
}
$original=basename(str_replace('\\','/',(string)$file['name']));
$ext=strtolower(pathinfo($original,PATHINFO_EXTENSION));
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$valid=false;
if (!preg_match('/[\x00-\x1f\x7f]/', $original) && mb_strlen($original)<=255) {
    if ($ext==='pdf' && $mime==='application/pdf') {
        $fh=fopen($file['tmp_name'],'rb'); $valid=$fh && fread($fh,5)==='%PDF-'; if ($fh) { fclose($fh); }
    } elseif ($ext==='docx' && in_array($mime,['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],true)) {
        // Inspect the ZIP container without extracting it. Bound its expansion and reject macros.
        $temporary=tempnam(sys_get_temp_dir(),'hac-zip-'); $zip=$temporary ? $temporary.'.zip' : false;
        try {
            if (!$temporary || !$zip || !rename($temporary,$zip) || !copy($file['tmp_name'],$zip)) { throw new RuntimeException('Temporary document inspection failed'); }
            $archive=new PharData($zip,0,null,Phar::ZIP);
            if (!isset($archive['[Content_Types].xml'], $archive['_rels/.rels'], $archive['word/document.xml']) || $archive['[Content_Types].xml']->getSize()>65536) { throw new RuntimeException('Missing document parts'); }
            $types=$archive['[Content_Types].xml']->getContent();
            if (!str_contains($types,'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') || stripos($types,'macroEnabled')!==false) { throw new RuntimeException('Invalid document content types'); }
            $count=0; $expanded=0;
            foreach (new RecursiveIteratorIterator($archive) as $entry) {
                $count++; $expanded+=$entry->getSize(); $name=$entry->getPathName();
                if ($count>512 || $expanded>12*1024*1024 || preg_match('~(?:\.\.|\\\\|vbaProject|\.exe$|\.dll$)~i',$name)) { throw new RuntimeException('Invalid document archive'); }
            }
            $valid=true;
        } catch (Throwable $ex) { $valid=false; }
        finally { unset($archive); if ($zip && is_file($zip)) { @unlink($zip); } if ($temporary && is_file($temporary)) { @unlink($temporary); } }
    }
}
if (!$valid) {
    audit('public_post_upload','denied',['object_type'=>'public_post','object_id'=>$id,'reason'=>'file_type','http_status'=>422]);
    abort_page(422,'지원하지 않는 파일입니다','정상적인 PDF 또는 DOCX 파일을 선택해 주세요.');
}
$mime=$ext==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
$dir=APP_ROOT.'/storage/public-post-files';
if (!is_dir($dir) && !mkdir($dir,0770,true) && !is_dir($dir)) { throw new RuntimeException('Cannot create public post storage'); }
$stored=bin2hex(random_bytes(20)).'.'.$ext; $path=$dir.'/'.$stored;
if (!move_uploaded_file($file['tmp_name'],$path)) { throw new RuntimeException('Cannot store uploaded document'); }
try {
    query('INSERT INTO public_post_files(post_id,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?)',[$id,$original,$stored,$mime,(int)$file['size']]);
} catch (Throwable $ex) { @unlink($path); throw $ex; }
audit('public_post_upload','success',['object_type'=>'public_post','object_id'=>$id,'bytes'=>(int)$file['size'],'http_status'=>303]);
redirect_to('/content-admin/posts.php?id='.$id,'첨부파일을 등록했습니다.');
