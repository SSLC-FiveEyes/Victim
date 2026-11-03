<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$pdo=db();
if (!(int)$pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn()) {
    $notices = [
        ['업무안내','2026년 하반기 시설 정기점검 보고서 제출 안내',"협력업체 담당자는 배정된 작업을 확인하고 점검 결과와 첨부자료를 제출해 주시기 바랍니다.\n제출한 보고서는 담당 부서의 검토 후 승인 또는 보완 요청으로 안내됩니다.\n이 공지는 교육용 가상 업무 안내입니다.",1,'2026-10-27 09:00:00'],
        ['서비스안내','협력업무 포털 개편 및 이전 자료실 이용 안내',"신규 업무는 협력업무 포털에서 처리합니다. 과거 보고서는 이전 자료실에서 조회할 수 있습니다.\n자료 접근 관련 문의는 소속 부서 또는 업체 계정관리자에게 전달해 주세요.",1,'2026-10-26 10:00:00'],
        ['안전소식','가을철 공항시설 합동 안전점검 실시',"터미널 공용구역과 안내시설을 대상으로 합동 점검을 실시합니다.\n모든 시설명과 작업 내용은 실습을 위한 합성 정보입니다.",0,'2026-10-24 14:00:00'],
        ['업무안내','협력업체 계정 및 업무 담당자 변경 절차',"담당자 변경 시 소속 업체와 부서의 승인 권한을 함께 확인해 주세요.\n변경 기록과 미완료 업무는 인수인계 자료에 포함해 주세요.",0,'2026-10-22 09:30:00'],
        ['자료안내','시설 점검보고서 작성 안내서 배포',"업무 자료실에서 작성 안내서를 확인할 수 있습니다. 제출 전 작업번호, 점검일, 조치 내용을 확인해 주세요.",0,'2026-10-20 11:00:00'],
    ];
    foreach($notices as $row) { query('INSERT INTO notices(category,title,body,is_pinned,published_at) VALUES(?,?,?,?,?)',$row); }
}
$titles=['터미널 조명 정기점검','여객 안내표지 시인성 점검','편의시설 예방 정비','공용 휴게구역 시설 점검','종합 안내시설 상태 점검'];
foreach(query('SELECT id,title,status FROM jobs WHERE id<=25 ORDER BY id')->fetchAll() as $j) {
    $id=(int)$j['id'];
    if(str_starts_with($j['title'],'가상 시설 유지보수 작업')) {
        query('UPDATE jobs SET title=?,description=? WHERE id=?',[$titles[($id-1)%5].' · '.sprintf('%02d',$id),'정기 점검계획에 따른 시설 상태 확인 및 예방 정비입니다. 점검 결과와 후속 조치사항을 보고서로 제출해 주세요. 실제 운영시설과 관련 없는 합성 작업입니다.',$id]);
    }
    if($id<=20 && !query('SELECT 1 FROM documents WHERE job_id=?',[$id])->fetchColumn()) {
        $actor=$id%2===1?4:5;
        $content="[SYNTHETIC-ONLY] 하늘공항공사 시설 점검자료\n자료번호: HAP-2026-".sprintf('%04d',$id)."\n업체: ".($id%2===1?'가상 협력업체 A':'가상 협력업체 B')."\n내용: 실습용 시설 점검 결과 및 후속 조치 기록입니다.\n실제 공항·개인·운영 정보는 포함하지 않습니다.\n";
        $stored='seed-report-'.sprintf('%04d',$id).'.txt';
        if(!is_dir(APP_ROOT.'/storage/documents')) { mkdir(APP_ROOT.'/storage/documents',0770,true); }
        file_put_contents(APP_ROOT.'/storage/documents/'.$stored,$content);
        query('INSERT INTO documents(job_id,uploaded_by,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,$actor,'시설점검보고서_'.sprintf('%04d',$id).'.txt',$stored,'text/plain',strlen($content)]);
    }
    if(in_array($j['status'],['SUBMITTED','APPROVED'],true) && !query('SELECT 1 FROM job_reports WHERE job_id=?',[$id])->fetchColumn()) {
        query('INSERT INTO job_reports(job_id,author_id,report_text) VALUES(?,?,?)',[$id,$id%2===1?4:5,'정기 점검을 완료했습니다. 점검 항목의 상태와 후속 조치사항을 첨부자료에 기록했습니다. (합성 보고서)']);
    }
}
// Connected, synthetic case used to demonstrate normal work and the legacy archive boundary.
$scenarioId=(int)query("SELECT id FROM jobs WHERE project_ref='HAC-2026-FL-014' LIMIT 1")->fetchColumn();
if(!$scenarioId) {
    query("INSERT INTO jobs(facility_id,created_by,title,project_ref,description,status,due_at,handover_status) VALUES(?,?,?,?,?,'REJECTED',?,'PENDING_ARCHIVE')",[
        4,2,'가족휴게공간 개선사업 최종 점검 및 자료 이관','HAC-2026-FL-014',
        "가족휴게공간 개선사업의 최종 검수 전, 신규 포털의 점검 결과와 개편 전 자료실의 이전 점검기록을 대조합니다. 협력업체는 보완 보고서를 제출하고, 운영지원팀은 자료 이관 범위와 폐기 조건을 확인합니다. 모든 기관명·업무·자료는 관제 실습을 위한 합성 정보입니다.",'2026-11-07 18:00:00'
    ]);
    $scenarioId=(int)$pdo->lastInsertId();
    query('INSERT INTO job_assignments(job_id,company_id,assigned_by) VALUES(?,?,?)',[$scenarioId,1,2]);
    query('INSERT INTO job_reports(job_id,author_id,report_text) VALUES(?,?,?)',[$scenarioId,4,'휴게공간 동선과 안내표지 점검을 완료했습니다. 이전 점검기록의 조치 여부를 대조했으나, 2024년 자료의 이관 확인란이 비어 있어 보완 확인이 필요합니다.']);
    query('INSERT INTO approval_history(job_id,actor_id,previous_status,new_status,decision) VALUES(?,?,?,?,?)',[$scenarioId,2,'SUBMITTED','REJECTED','REJECT']);
    $updates=[
        ['ASSIGNMENT',2,'최종 검수 업무를 가상 협력업체 A에 배정했습니다. 이전 점검기록 대조와 이관 확인을 함께 진행합니다.'],
        ['REPORT',4,'1차 점검 결과를 제출했습니다. 휴게공간 안내표지와 유아동반 동선의 보완 항목을 첨부했습니다.'],
        ['REVIEW',2,'이전 자료실의 2024년 점검기록과 조치 완료 근거를 대조해 주세요. 이관 대상과 보존 대상도 구분해 재제출을 요청합니다.'],
        ['HANDOVER',2,'전임 담당자 인수인계 메모에 “자료 이관 후 폐기”만 남아 있습니다. 완료 담당자와 확인 근거를 이번 작업에 남깁니다.'],
        ['ARCHIVE',2,'구형 자료실은 이관 확인 전까지 제한적으로 유지합니다. 자료 소유 업체와 현재 배정 범위를 확인한 뒤 접근합니다.'],
    ];
    foreach($updates as [$type,$actor,$body]) { query('INSERT INTO job_updates(job_id,actor_id,update_type,body) VALUES(?,?,?,?)',[$scenarioId,$actor,$type,$body]); }
    $content="[SYNTHETIC-ONLY] 가족휴게공간 개선사업 이전 점검기록\n관리번호: HAC-2026-FL-014-ARC\n작성년도: 2024\n상태: 신규 포털 이관 확인 대기\n내용: 안내표지와 휴게공간 동선에 대한 합성 점검기록입니다. 실제 공항·개인·운영 정보는 포함하지 않습니다.\n";
    $stored='hac-2026-fl-014-legacy.txt';
    if(!is_dir(APP_ROOT.'/storage/documents')) { mkdir(APP_ROOT.'/storage/documents',0770,true); }
    file_put_contents(APP_ROOT.'/storage/documents/'.$stored,$content);
    query('INSERT INTO documents(job_id,uploaded_by,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$scenarioId,4,'가족휴게공간_2024_이전점검기록.txt',$stored,'text/plain',strlen($content)]);
}
echo "Portal notices, reports and synthetic documents ready.\n";
