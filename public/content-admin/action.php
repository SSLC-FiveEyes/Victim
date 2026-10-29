<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/public_content.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); abort_page(405,'지원하지 않는 요청입니다','자료 관리 화면에서 이용해 주세요.'); }
$u=public_content_admin_required();
check_csrf();
$action=(string)($_POST['action'] ?? 'save');
$id=(int)($_POST['id'] ?? 0);
$old=$id ? query('SELECT * FROM public_content WHERE id=?',[$id])->fetch() : false;
if ($id && !$old) { abort_page(404,'자료를 찾을 수 없습니다','목록에서 다시 확인해 주세요.'); }
if ($action==='delete') {
    if (!$old) { abort_page(404,'자료를 찾을 수 없습니다','목록에서 다시 확인해 주세요.'); }
    $files=public_content_files($id);
    query('DELETE FROM public_content WHERE id=?',[$id]);
    foreach ($files as $file) {
        $name=$file['stored_filename'];
        if ($name===basename($name) && preg_match('/\A[a-zA-Z0-9_.-]+\z/D',$name)) { @unlink(APP_ROOT.'/storage/public-content/'.$name); }
    }
    audit('public_content_delete','success',['object_type'=>'public_content','object_id'=>$id,'http_status'=>303]);
    redirect_to('/content-admin/','공개자료를 삭제했습니다.');
}
if ($action!=='save') { abort_page(422,'요청을 확인해 주세요','지원하지 않는 작업입니다.'); }
$kind=(string)($_POST['kind'] ?? '');
$category=limited_text($_POST['category'] ?? '',80);
$title=limited_text($_POST['title'] ?? '',200);
$body=limited_text($_POST['body'] ?? '',20000);
$date=(string)($_POST['published_on'] ?? '');
$d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
if (!isset(public_content_kinds()[$kind]) || $category==='' || $title==='' || $body==='' || !$d || $d->format('Y-m-d')!==$date) {
    abort_page(422,'입력 내용을 확인해 주세요','유형·분류·제목·내용과 올바른 게시일을 입력해 주세요.');
}
$published=isset($_POST['is_published']) ? 1 : 0;
$uploads=[];
foreach (['cover','attachment'] as $purpose) {
    $file=$_FILES[$purpose] ?? null;
    if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) { continue; }
    if ($file['error']!==UPLOAD_ERR_OK || $file['size']<=0 || $file['size']>2*1024*1024) {
        abort_page(422,'첨부자료를 확인해 주세요','각 파일은 2MB 이하로 첨부해 주세요.');
    }
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $valid = $purpose==='cover'
        ? in_array($ext,['jpg','jpeg','png','webp'],true) && in_array($mime,['image/jpeg','image/png','image/webp'],true) && (($image=@getimagesize($file['tmp_name'])) !== false) && ($image['mime'] ?? '') === $mime && (($ext==='png' && $mime==='image/png') || ($ext==='webp' && $mime==='image/webp') || (in_array($ext,['jpg','jpeg'],true) && $mime==='image/jpeg'))
        : (($ext==='pdf' && $mime==='application/pdf') || ($ext==='txt' && $mime==='text/plain') || ($ext==='docx' && valid_public_docx($file['tmp_name'],(string)$mime)));
    if (!$valid) { audit('public_content_upload','denied',['reason'=>'file_type','http_status'=>422]); abort_page(422,'지원하지 않는 파일입니다','표지·사진은 JPG, PNG, WebP, 첨부자료는 PDF, DOCX 또는 TXT 파일을 이용해 주세요.'); }
    if ($purpose==='attachment' && $ext==='docx') { $mime='application/vnd.openxmlformats-officedocument.wordprocessingml.document'; }
    $file['mime']=$mime; $file['extension']=$ext;
    $uploads[$purpose]=$file;
}
$pdo=db(); $newPaths=[]; $oldPaths=[];
try {
    $pdo->beginTransaction();
    if ($id) {
        query('UPDATE public_content SET kind=?,category=?,title=?,body=?,published_on=?,is_published=? WHERE id=?',[$kind,$category,$title,$body,$date,$published,$id]);
    } else {
        query('INSERT INTO public_content(kind,category,title,body,published_on,is_published,created_by) VALUES(?,?,?,?,?,?,?)',[$kind,$category,$title,$body,$date,$published,$u['id']]);
        $id=(int)$pdo->lastInsertId();
    }
    $dir=APP_ROOT.'/storage/public-content';
    if (!is_dir($dir) && !mkdir($dir,0770,true) && !is_dir($dir)) { throw new RuntimeException('Cannot create public content directory'); }
    foreach ($uploads as $purpose=>$file) {
        $stored=bin2hex(random_bytes(20)).'.'.$file['extension'];
        $path=$dir.'/'.$stored;
        if (!move_uploaded_file($file['tmp_name'],$path)) { throw new RuntimeException('Cannot store uploaded file'); }
        $newPaths[]=$path;
        $previous=query('SELECT stored_filename FROM public_content_files WHERE content_id=? AND purpose=? FOR UPDATE',[$id,$purpose])->fetchColumn();
        if ($previous) {
            query('DELETE FROM public_content_files WHERE content_id=? AND purpose=?',[$id,$purpose]);
            if ($previous===basename($previous) && preg_match('/\A[a-zA-Z0-9_.-]+\z/D',$previous)) { $oldPaths[]=$dir.'/'.$previous; }
        }
        $original=mb_substr(str_replace(["\r","\n"],'',basename($file['name'])),0,255);
        query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,$purpose,$original,$stored,$file['mime'],$file['size']]);
    }
    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    foreach ($newPaths as $path) { @unlink($path); }
    throw $ex;
}
foreach ($oldPaths as $path) { @unlink($path); }
foreach ($uploads as $file) { audit('public_content_upload','success',['object_type'=>'public_content','object_id'=>$id,'bytes'=>(int)$file['size'],'http_status'=>303]); }
audit('public_content_save','success',['object_type'=>'public_content','object_id'=>$id,'to_status'=>$published?'PUBLISHED':'DRAFT','http_status'=>303]);
redirect_to('/content-admin/?id='.$id,'자료를 저장했습니다.');
