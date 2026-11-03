<?php
require_once dirname(__DIR__,2).'/app/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') { header('Allow: POST'); abort_page(405,'지원하지 않는 요청입니다','업무 화면의 제출 버튼을 이용해 주세요.'); }
$u=workforce_required(); check_csrf(); $action=(string)($_POST['action']??'');
if(!in_array($action,['create_job','submit_report','approve','reject','add_update'],true)) { abort_page(422,'요청을 확인해 주세요','지원하지 않는 업무입니다.'); }
$pdo=db(); $savedFile=null;
try {
    if($action==='create_job') {
        if($u['role']!=='STAFF') { audit('job_create','denied',['http_status'=>403]); abort_page(403,'접근 권한이 없습니다','공사 담당자만 작업을 등록할 수 있습니다.'); }
        $title=limited_text($_POST['title']??'',200); $description=limited_text($_POST['description']??'',5000);
        $f=query('SELECT * FROM facilities WHERE id=? AND department_id=?',[(int)($_POST['facility_id']??0),$u['department_id']])->fetch();
        $company=query("SELECT id FROM companies WHERE id=? AND contract_status='ACTIVE'",[(int)($_POST['company_id']??0)])->fetchColumn();
        if(!$f||!$company||$title===''||$description==='') { abort_page(422,'입력 내용을 확인해 주세요','담당 시설과 유효한 배정 업체, 작업 내용을 확인해 주세요.'); }
        $pdo->beginTransaction();
        query("INSERT INTO jobs(facility_id,created_by,title,description,status) VALUES(?,?,?,?,'ASSIGNED')",[$f['id'],$u['id'],$title,$description]); $id=(int)$pdo->lastInsertId();
        query('INSERT INTO job_assignments(job_id,company_id,assigned_by) VALUES(?,?,?)',[$id,$company,$u['id']]); $pdo->commit();
        audit('job_create','success',['object_type'=>'job','object_id'=>$id,'owner_company_id'=>(int)$company,'department_id'=>(int)$f['department_id'],'to_status'=>'ASSIGNED','http_status'=>303]);
        redirect_to('/portal/job.php?id='.$id,'작업을 등록하고 협력업체에 배정했습니다.');
    }
    $id=(int)($_POST['job_id']??0); $j=job($id);
    if(!$j) { abort_page(404,'작업을 찾을 수 없습니다','작업 목록에서 다시 확인해 주세요.'); }
    enforce_job($u,$j,$action);
    $report=''; $upload=null;
    if($action==='add_update') {
        $body=limited_text($_POST['body']??'',1200);
        if($body==='') { abort_page(422,'업무 메모를 작성해 주세요','기록할 내용을 입력한 뒤 다시 시도해 주세요.'); }
        $type=$u['role']==='STAFF' ? 'HANDOVER' : 'NOTE';
        $pdo->beginTransaction();
        query('INSERT INTO job_updates(job_id,actor_id,update_type,body) VALUES(?,?,?,?)',[$id,$u['id'],$type,$body]);
        $pdo->commit();
        audit('job_update','success',['object_type'=>'job','object_id'=>$id,'http_status'=>303]);
        redirect_to('/portal/job.php?id='.$id,'업무 기록을 추가했습니다.');
    }
    if($action==='submit_report') {
        if($u['role']!=='CONTRACTOR') { abort_page(403,'접근 권한이 없습니다','배정된 협력업체가 결과를 제출할 수 있습니다.'); }
        $report=limited_text($_POST['report_text']??'',10000);
        if($report==='') { abort_page(422,'점검 결과를 작성해 주세요','빈 보고서는 제출할 수 없습니다.'); }
        $upload=$_FILES['report_file']??null;
        if($upload && $upload['error']!==UPLOAD_ERR_NO_FILE) {
            if($upload['error']!==UPLOAD_ERR_OK || $upload['size']>2*1024*1024) { abort_page(422,'첨부자료를 확인해 주세요','PDF 또는 TXT 파일을 2MB 이하로 첨부해 주세요.'); }
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $ext=strtolower(pathinfo($upload['name'],PATHINFO_EXTENSION));
            if(!(($ext==='pdf'&&$mime==='application/pdf')||($ext==='txt'&&in_array($mime,['text/plain','application/x-empty'],true)))) {
                audit('report_upload','denied',['reason'=>'file_type','http_status'=>422]); abort_page(422,'지원하지 않는 파일입니다','PDF 또는 TXT 자료를 첨부해 주세요.');
            }
            $upload['mime']=$mime==='application/x-empty'?'text/plain':$mime; $upload['extension']=$ext;
        } else { $upload=null; }
    } elseif(!can_approve($u,$j)) {
        audit('job_review','denied',['object_type'=>'job','object_id'=>$id,'reason'=>'current_department_or_permission','http_status'=>403]); abort_page(403,'검토 권한이 없습니다','현재 담당 부서와 승인 권한을 확인해 주세요.');
    }
    $pdo->beginTransaction(); $locked=query('SELECT status FROM jobs WHERE id=? FOR UPDATE',[$id])->fetch();
    $from=$locked['status'];
    $valid=$action==='submit_report'?in_array($from,['ASSIGNED','REJECTED'],true):$from==='SUBMITTED';
    if(!$valid) { $pdo->rollBack(); abort_page(409,'업무 상태가 변경되었습니다','현재 상태에서 처리할 수 없습니다. 작업 내용을 새로 확인해 주세요.'); }
    if($action==='submit_report') {
        query('INSERT INTO job_reports(job_id,author_id,report_text) VALUES(?,?,?)',[$id,$u['id'],$report]);
        query('INSERT INTO job_updates(job_id,actor_id,update_type,body) VALUES(?,?,?,?)',[$id,$u['id'],'REPORT','점검 결과와 첨부자료를 제출했습니다. 담당자 검토를 기다립니다.']);
        if($upload) {
            $stored=bin2hex(random_bytes(20)).'.'.$upload['extension']; $savedFile=APP_ROOT.'/storage/documents/'.$stored;
            if(!move_uploaded_file($upload['tmp_name'],$savedFile)) { throw new RuntimeException('Failed to store report'); }
            query('INSERT INTO documents(job_id,uploaded_by,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,$u['id'],mb_substr(basename($upload['name']),0,255),$stored,$upload['mime'],$upload['size']]);
        }
        $to='SUBMITTED'; $event='report_submit';
    } else {
        $to=$action==='approve'?'APPROVED':'REJECTED'; $event='job_review';
        query('INSERT INTO approval_history(job_id,actor_id,previous_status,new_status,decision) VALUES(?,?,?,?,?)',[$id,$u['id'],$from,$to,$action==='approve'?'APPROVE':'REJECT']);
        $reviewNote=limited_text($_POST['review_note']??'',1200);
        $defaultNote=$action==='approve'?'점검 결과를 검토하고 작업을 승인했습니다.':'보완이 필요한 항목을 확인해 재제출을 요청했습니다.';
        query('INSERT INTO job_updates(job_id,actor_id,update_type,body) VALUES(?,?,?,?)',[$id,$u['id'],'REVIEW',$reviewNote!==''?$reviewNote:$defaultNote]);
    }
    query('UPDATE jobs SET status=? WHERE id=?',[$to,$id]); $pdo->commit();
    audit($event,'success',['object_type'=>'job','object_id'=>$id,'from_status'=>$from,'to_status'=>$to,'http_status'=>303]);
    redirect_to('/portal/job.php?id='.$id,$action==='submit_report'?'점검보고서를 제출했습니다. 담당자 검토 후 결과를 확인해 주세요.':'검토 결과를 등록했습니다.');
} catch(Throwable $ex) {
    if($pdo->inTransaction()) { $pdo->rollBack(); }
    if($savedFile && is_file($savedFile)) { unlink($savedFile); }
    throw $ex;
}
