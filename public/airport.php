<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/public-info.php';
require_once APP_ROOT.'/app/reservations.php';
$direction=(string)($_GET['direction']??'departure');
if(!in_array($direction,['departure','arrival'],true)) { $direction='departure'; }
$q=limited_text($_GET['q']??'',60); $flightDate=public_flight_date();
$flights=array_filter(public_flight_schedule(),fn($f)=>$f['direction']===$direction && ($q==='' || mb_stripos(implode(' ',$f),$q)!==false));
$parkingOffers=query('SELECT id,title,price,location FROM service_offers WHERE kind=? ORDER BY id',['주차'])->fetchAll();
$zoneId=(int)($_GET['zone']??($parkingOffers[0]['id']??0)); $zone=null;
foreach($parkingOffers as $offer) { if((int)$offer['id']===$zoneId) { $zone=$offer; } }
if($parkingOffers && !$zone) { abort_page(422,'주차 구역을 확인해 주세요','이용할 주차 구역을 선택해 주세요.'); }
$vehicle=(string)($_GET['vehicle']??'standard');
if($zone && !in_array($vehicle,['standard','compact'],true)) { abort_page(422,'차종을 확인해 주세요','일반 또는 경차를 선택해 주세요.'); }
$minutes=null; $fee=null;
if($zone && isset($_GET['minutes'])) {
    $minutes=filter_var($_GET['minutes'],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>43200]]);
    if($minutes===false) { abort_page(422,'주차 시간을 확인해 주세요','0분부터 30일 이내의 시간을 입력해 주세요.'); }
    $fee=parking_fee($minutes,(int)$zone['price'],$vehicle);
}
page_header('공항이용 안내','airport');
sub_hero('공항이용 안내','여행을 준비하는 순간부터 도착 후까지, 편안한 여정을 안내합니다.','공항이용');
?>
<main id="main" class="container content-section">
<nav class="section-links" aria-label="공항이용 메뉴"><a href="#flights">출발·도착</a><a href="#parking">교통·주차</a><a href="#guide">편의시설·이용안내</a></nav>
<section id="flights" class="service-section"><div class="section-heading"><div><span class="eyebrow">FLIGHT INFORMATION</span><h2>하늘공항 출발·도착</h2><p><?=e($flightDate)?> 운항 안내 예시 · 선택한 날짜와 관계없이 같은 일정이 표시되며 실시간 운항·지연 정보는 제공하지 않습니다.</p></div></div>
<form class="flight-form" method="get" action="#flights"><label for="flight-date">조회 날짜</label><input id="flight-date" type="date" name="date" min="2026-01-01" max="2027-12-31" value="<?=e($flightDate)?>"><label class="sr-only" for="direction">출발·도착 선택</label><select id="direction" name="direction"><option value="departure" <?=$direction==='departure'?'selected':''?>>출발</option><option value="arrival" <?=$direction==='arrival'?'selected':''?>>도착</option></select><label class="sr-only" for="q">목적지 또는 편명</label><input id="q" name="q" value="<?=e($q)?>" placeholder="목적지 또는 편명"><button class="button">조회</button></form>
<div class="table-wrap"><table><caption class="sr-only"><?=e($flightDate)?> 하늘공항 운항 안내 예시</caption><thead><tr><th scope="col"><?=$direction==='departure'?'출발':'도착'?> 시각</th><th scope="col">항공사·편명</th><th scope="col"><?=$direction==='departure'?'도착지':'출발지'?></th><th scope="col"><?=$direction==='departure'?'도착':'출발'?> 시각</th><th scope="col">안내</th></tr></thead><tbody><?php foreach($flights as $f):?><tr><td class="flight-time"><?=e($f['time'])?></td><td><?=e($f['airline'])?><small class="table-sub"><?=e($f['number'])?></small></td><td><?=e($direction==='departure'?$f['to']:$f['from'])?></td><td><?=e($direction==='departure'?$f['arrival_time']:$f['departure_time'])?></td><td><span class="badge"><?=e($f['status'])?></span></td></tr><?php endforeach;?><?php if(!$flights):?><tr><td colspan="5" class="empty">검색 결과가 없습니다.</td></tr><?php endif;?></tbody></table></div><p class="muted">항공권 신청은 안내용이며 실제 발권·결제와 연결되지 않습니다. 돌아오는 편의 출발 시각과 하늘공항 도착 시각은 다릅니다.</p></section>
<section id="parking" class="service-section"><div class="section-heading"><div><span class="eyebrow">GETTING HERE</span><h2>교통·주차 안내</h2><p>하늘역·교통광장과 단기·장기 주차장에서 터미널까지 이어집니다.</p></div></div>
<div class="audience-grid"><article class="audience-card"><?=icon('building',30)?><h3>대중교통</h3><p>하늘역에서 터미널 연결통로를 이용하세요. H100·H200 버스는 터미널 1층 교통광장에서 탑승합니다.</p><a class="inline-link" href="/data.php?dataset=transport">교통연계 목록 →</a></article><article class="audience-card"><?=icon('clock',30)?><h3>주차구역 선택</h3><p>단기 A구역은 터미널 앞, 장기 B구역은 연결 보행로를 이용합니다. 구역별 요금 상한을 확인하세요.</p><p><strong>신청·조회·취소 안내</strong><br>이 사이트에서의 신청은 실제 주차면 확보·결제·입출차와 연결되지 않습니다.</p><a class="inline-link" href="/reservations/?kind=<?=urlencode('주차')?>">주차 신청 안내 →</a></article><article class="audience-card"><h3>예상 주차요금</h3><?php if($zone):?><form class="service-form" method="get" action="#parking"><label for="zone">주차구역</label><select id="zone" name="zone"><?php foreach($parkingOffers as $offer):?><option value="<?=$offer['id']?>" <?=(int)$offer['id']===$zoneId?'selected':''?>><?=e($offer['title'])?></option><?php endforeach;?></select><label for="vehicle">차종</label><select id="vehicle" name="vehicle"><option value="standard" <?=$vehicle==='standard'?'selected':''?>>일반</option><option value="compact" <?=$vehicle==='compact'?'selected':''?>>경차 · 50% 할인</option></select><label for="minutes">이용 시간 (분)</label><input id="minutes" name="minutes" type="number" min="0" max="43200" required value="<?=e($minutes??120)?>"><button class="button button-outline">예상요금 계산</button></form><?php if($fee!==null):?><p class="fee-result" role="status"><?=number_format($fee)?>원</p><?php endif;?><small>최초 30분 무료, 이후 15분당 500원. 선택 구역의 24시간당 최대 <?=number_format((int)$zone['price'])?>원. 안내용 요금이며 실제 공항 요금과 연결되지 않습니다.</small><?php else:?><p>현재 확인할 수 있는 주차구역이 없어 요금을 계산할 수 없습니다.</p><?php endif;?></article></div>
<div class="parking-guide-links"><a class="button button-outline" href="/service.php?topic=parking-guide">교통·주차 상세 안내 →</a><a class="button button-outline" href="/data.php?dataset=parking">주차장 기본현황 →</a></div></section>
<section id="guide" class="service-section"><div class="section-heading"><div><span class="eyebrow">A COMFORTABLE JOURNEY</span><h2>누구나 편안한 공항</h2></div></div><div class="business-grid"><article class="business-card"><h3>가족휴게실</h3><p>여객터미널 2층 F102. 정규 운영시간은 06:00~22:00이며 자세한 이용 안내를 확인하세요.</p><a class="inline-link" href="/facilities.php?facility=F102">위치·운영 안내 →</a></article><article class="business-card"><h3>어린이 공항교실</h3><p>공항의 역할과 안내표지를 알아보는 60분 문화 프로그램을 만나보세요.</p><a class="inline-link" href="/service.php?topic=airport-class">프로그램·신청 안내 →</a></article><article class="business-card"><h3>하늘 회의실 A</h3><p>지원센터 2층의 8인 회의공간. 공간 구성과 이용요금, 사전 신청 안내를 확인하세요.</p><a class="inline-link" href="/service.php?topic=meeting-a">이용·대관 안내 →</a></article></div></section>
</main><?php page_footer(); ?>
