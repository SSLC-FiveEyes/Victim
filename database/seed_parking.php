<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Add missing zone records only; existing prices, capacities and bookings stay intact.
$definitions = [
    '하늘공항 단기주차'=>['haneul-short','단기주차 A구역','터미널 앞 A구역에서 보행자 전용 횡단로를 따라 1층 출입구로 이동합니다.'],
    '하늘공항 장기주차'=>['haneul-long','장기주차 B구역','B구역 연결보행로를 따라 터미널로 이동합니다. 짐이 많은 경우 이동 시간을 여유 있게 잡아 주세요.'],
    '가람공항 주차'=>['garam-west','가람공항 서편 주차구역','가람 터미널 서편 보행로를 이용합니다. 차량 진입로와 보행 동선을 구분해 주세요.'],
    '누리공항 주차'=>['nuri-east','누리공항 동편 주차구역','누리 터미널 동편 보행로를 이용합니다. 가까운 출입구 위치를 미리 확인해 주세요.'],
];
$added=0;
foreach ($definitions as $title=>[$code,$name,$directions]) {
    $offer=query("SELECT * FROM service_offers WHERE kind='주차' AND title=?",[$title])->fetch();
    if (!$offer || query('SELECT 1 FROM parking_zones WHERE offer_id=? OR code=?',[$offer['id'],$code])->fetchColumn()) { continue; }
    query('INSERT INTO parking_zones(offer_id,code,name,directions,capacity,daily_cap) VALUES(?,?,?,?,?,?)',[$offer['id'],$code,$name,$directions,max(1,(int)$offer['capacity']),(int)$offer['price']]);
    $added++;
}
echo 'Parking zones ready; added '.$added.'.'.PHP_EOL;
