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
echo "Portal notices, reports and synthetic documents ready.\n";
