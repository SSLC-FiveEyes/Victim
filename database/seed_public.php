<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$password=getenv('AIRPORT_DEMO_PASSWORD');
if(!$password) { throw new RuntimeException('AIRPORT_DEMO_PASSWORD required'); }
foreach(['visitor_a'=>'가상 이용자 가','visitor_b'=>'가상 이용자 나'] as $name=>$fullName) {
    if(!query('SELECT 1 FROM users WHERE username=?',[$name])->fetchColumn()) {
        query("INSERT INTO users(username,password_hash,full_name,role) VALUES(?,?,?,'VISITOR')",[$name,password_hash($password,PASSWORD_DEFAULT),$fullName]);
    }
}
if(!query('SELECT 1 FROM public_posts LIMIT 1')->fetchColumn()) {
    foreach([
        ['입찰','여객터미널 안내시설 유지보수 용역 공고','가상 사업의 과업 범위와 계약 일정을 안내합니다. 제안요청 자료 확인 후 업체 내부 검토를 진행해 주세요. 이 사이트에서는 실제 입찰·계약 접수를 받지 않습니다.','2026-10-27','2026-11-06'],
        ['입찰','공용 휴게공간 환경개선 물품 구매 안내','교육용 물품 구매 계획입니다. 업체는 공고와 공개 서식을 열람할 수 있습니다. 실제 조달 시스템과 연결되지 않습니다.','2026-10-23','2026-11-03'],
        ['채용','2026년 하반기 신입직원 채용 안내','가상 채용 절차: 공고 확인 → 지원서 준비 → 별도 채용 시스템 지원 → 전형 결과 확인. 이 교육 사이트에서는 지원서와 개인정보를 수집하지 않습니다.','2026-10-26','2026-11-09'],
        ['채용','시설 운영 직무 소개 및 채용 일정 안내','시설관리·운영지원·안전관리 직무를 소개하는 가상 게시물입니다. 모든 일정은 실습용 예시입니다.','2026-10-20',null],
        ['정보공개','2026년 공항 서비스 개선 추진계획','여객 편의시설 점검, 안내정보 개선, 고객 의견 처리 체계의 가상 추진계획입니다. 공개 정보 열람은 로그인을 요구하지 않습니다.','2026-10-22',null],
        ['정보공개','공개자료 및 정보공개 절차 안내','사전 공개자료에서 필요한 정보를 확인합니다. 실제 정보공개청구 접수 기능은 이 버전에 포함되지 않습니다.','2026-10-19',null],
    ] as $row) { query('INSERT INTO public_posts(category,title,body,published_on,closes_on) VALUES(?,?,?,?,?)',$row); }
}
if(!query('SELECT 1 FROM customer_tickets LIMIT 1')->fetchColumn()) {
    foreach([['visitor_a',2,'주차·교통','주차요금 확인 방법 문의','이용 전 예상 주차요금을 어디에서 확인할 수 있나요? (합성 문의)'],['visitor_b',1,'시설 불편','공용 휴게구역 안내표지 개선 건의','휴게구역 안내표지의 위치를 더 쉽게 찾을 수 있도록 개선을 건의합니다. (합성 문의)']] as $row) {
        $owner=query('SELECT id FROM users WHERE username=?',[$row[0]])->fetchColumn();
        query('INSERT INTO customer_tickets(user_id,department_id,category,title,body) VALUES(?,?,?,?,?)',[$owner,...array_slice($row,1)]);
    }
}
if(!query('SELECT 1 FROM notices WHERE title=?',['하늘공항 이용안내 및 고객 문의 서비스 안내'])->fetchColumn()) {
    query('INSERT INTO notices(category,title,body,is_pinned,published_at) VALUES(?,?,?,?,?)',['이용안내','하늘공항 이용안내 및 고객 문의 서비스 안내','공항이용 메뉴에서 교통·주차·편의시설을 확인하세요. 고객 문의는 일반 이용자 계정으로 작성할 수 있습니다. 운항편과 요금은 실습용 가상 예시입니다.',1,'2026-10-27 12:00:00']);
}
echo "Public information, two visitor accounts and sample inquiries ready.\n";
