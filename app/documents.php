<?php
require_once __DIR__.'/bootstrap.php';
function serve_document(bool $legacy = false): never {
    $u=workforce_required(); $id=(int)($_GET['id']??0);
    $d=query('SELECT d.*, (SELECT a.company_id FROM job_assignments a WHERE a.job_id=d.job_id AND a.is_active=1 ORDER BY a.id DESC LIMIT 1) owner_company_id FROM documents d WHERE d.id=?',[$id])->fetch();
    if(!$d) { audit('document_download','not_found',['object_type'=>'document','object_id'=>$id,'http_status'=>404]); abort_page(404,'자료를 찾을 수 없습니다','자료실에서 다시 확인해 주세요.'); }
    $j=job((int)$d['job_id']); $allowed=$j&&can_view_job($u,$j); $decision='scope_checked';
    // Intentional educational defect, enabled only in the isolated legacy service.
    // Modern /download.php always enforces the current company/department boundary.
    if($legacy && LAB_MODE==='legacy-authz' && $j) {
        if($u['role']==='CONTRACTOR') { $allowed=true; $decision='legacy_company_check_omitted'; }
        elseif(query("SELECT 1 FROM granted_permissions WHERE user_id=? AND department_id=? AND permission_code='JOB_APPROVE' AND is_active=1",[$u['id'],$j['department_id']])->fetchColumn()) { $allowed=true; $decision='legacy_residual_grant_accepted'; }
    }
    $context=['object_type'=>'document','object_id'=>$id,'owner_company_id'=>$d['owner_company_id']===null?null:(int)$d['owner_company_id'],'department_id'=>(int)$j['department_id'],'authz_decision'=>$decision];
    if(!$allowed) { audit('document_download','denied',$context+['http_status'=>403]); abort_page(403,'자료 이용 권한이 없습니다','소속 부서 또는 배정된 업체의 자료만 이용할 수 있습니다.'); }
    $file=APP_ROOT.'/storage/documents/'.basename($d['stored_filename']);
    if(!is_file($file)) { audit('document_download','missing_file',$context+['http_status'=>404]); abort_page(404,'자료를 찾을 수 없습니다','담당자에게 자료 확인을 요청해 주세요.'); }
    $size=filesize($file);
    audit('document_download','success',$context+['bytes'=>$size,'http_status'=>200]);
    header('Content-Type: '.$d['mime_type']); header('Content-Length: '. $size);
    header("Content-Disposition: attachment; filename=\"report-".$id.'.'.($d['mime_type']==='application/pdf'?'pdf':'txt')."\"; filename*=UTF-8''".rawurlencode($d['original_filename']));
    readfile($file); exit;
}
