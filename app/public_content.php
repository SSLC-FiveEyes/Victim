<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function public_content_kinds(): array {
    return ['publication'=>'간행물','photo'=>'사진','notice'=>'공지사항','press'=>'보도자료','form'=>'서식'];
}
function can_manage_public_content(?array $u): bool {
    return $u !== null && $u['role'] === 'STAFF' && $u['department_id'] !== null
        && (bool)query("SELECT 1 FROM granted_permissions WHERE user_id=? AND department_id=? AND permission_code='PUBLIC_CONTENT_MANAGE' AND is_active=1", [$u['id'],$u['department_id']])->fetchColumn();
}
function public_content_admin_required(): array {
    $u = login_required();
    if (!can_manage_public_content($u)) {
        audit('public_content_admin','denied',['reason'=>'role_or_permission','http_status'=>403]);
        abort_page(403,'자료 관리 권한이 없습니다','공개자료 담당 직원만 이용할 수 있습니다.');
    }
    return $u;
}
function public_content_files(int $id): array {
    return query('SELECT * FROM public_content_files WHERE content_id=? ORDER BY purpose,id',[$id])->fetchAll();
}

/** Validate DOCX without extraction, rejecting macros and oversized archives. */
function valid_public_docx(string $path, string $mime): bool {
    if (!in_array($mime,['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],true)) { return false; }
    $temporary=tempnam(sys_get_temp_dir(),'hac-zip-'); $zip=$temporary ? $temporary.'.zip' : false;
    try {
        if (!$temporary || !$zip || !rename($temporary,$zip) || !copy($path,$zip)) { return false; }
        $archive=new PharData($zip,0,null,Phar::ZIP);
        if (!isset($archive['[Content_Types].xml'], $archive['_rels/.rels'], $archive['word/document.xml']) || $archive['[Content_Types].xml']->getSize()>65536) { return false; }
        $types=$archive['[Content_Types].xml']->getContent();
        if (!str_contains($types,'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml') || stripos($types,'macroEnabled')!==false) { return false; }
        $count=0; $expanded=0;
        foreach (new RecursiveIteratorIterator($archive) as $entry) {
            $count++; $expanded+=$entry->getSize(); $name=$entry->getPathName();
            if ($count>512 || $expanded>12*1024*1024 || preg_match('~(?:\.\.|\\\\|vbaProject|\.exe$|\.dll$)~i',$name)) { return false; }
        }
        return true;
    } catch (Throwable $ex) { return false; }
    finally { unset($archive); if ($zip && is_file($zip)) { @unlink($zip); } if ($temporary && is_file($temporary)) { @unlink($temporary); } }
}
