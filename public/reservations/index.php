<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/reservations.php';
$kind=(string)($_GET['kind']??'전체'); if(!in_array($kind,['전체',...reservation_kinds()],true)) { $kind='전체'; }
$q=limited_text($_GET['q']??'',80); $id=(int)($_GET['id']??0);
$offer=$id?query('SELECT * FROM service_offers WHERE id=?',[$id])->fetch():null;
if($id&&!$offer) { abort_page(404,'상품을 찾을 수 없습니다','통합예약 목록을 확인해 주세요.'); }
$rows=$kind==='전체'?query('SELECT * FROM service_offers WHERE title LIKE ? ORDER BY id',['%'.$q.'%'])->fetchAll():query('SELECT * FROM service_offers WHERE kind=? AND title LIKE ? ORDER BY id',[$kind,'%'.$q.'%'])->fetchAll();
$parking=$offer?parking_zone_for_offer((int)$offer['id']):false;
$entry=(string)($_GET['entry_at']??date('Y-m-d\T10:00',strtotime('+1 day')));
$exit=(string)($_GET['exit_at']??date('Y-m-d\T10:00',strtotime('+2 days')));
$vehicle=(string)($_GET['vehicle_type']??'standard'); $quote=null; $quoteError=null; $period=null;
if($parking&&isset($_GET['quote'])) {
    try { $period=parking_period($entry,$exit,$vehicle); $quote=parking_quote($parking,$period); }
    catch(ParkingProblem $ex) { $quoteError=$ex->getMessage(); }
}
page_header('통합예약','reservations'); sub_hero('통합예약','떠나는 순간부터 머무는 시간까지, 나에게 맞는 여행을 준비하세요.','통합예약');
?>
<main id="main" class="container content-section">
<nav class="section-links" aria-label="예약 분류"><?php foreach(['전체',...reservation_kinds()] as $k):?><a <?=$kind===$k?'class="selected" aria-current="page"':''?> href="?kind=<?=urlencode($k)?>"><?=e($k)?></a><?php endforeach;?></nav>
<?php
$serviceNotice = !$offer ? '신청은 실제 발권·결제·예약으로 연결되지 않습니다.' : match($offer['kind']) {
    '주차' => '신청 내역은 저장되지만 실제 주차면 확보와 결제는 이루어지지 않습니다.',
    '항공권' => '신청 내역은 저장되지만 실제 항공권 발권과 결제는 이루어지지 않습니다.',
    '면세품' => '신청 내역은 저장되지만 실제 상품 구매와 결제는 이루어지지 않습니다.',
    '호텔' => '신청 내역은 저장되지만 실제 숙박 예약과 결제는 이루어지지 않습니다.',
    '렌터카' => '신청 내역은 저장되지만 실제 차량 예약과 결제는 이루어지지 않습니다.',
    '교통약자' => '신청 내역은 저장되지만 실제 이동지원 서비스 배정으로 연결되지 않습니다.',
    '문화활동' => '신청 내역은 저장되지만 실제 참가권 발급이나 결제는 이루어지지 않습니다.',
    '공간대관' => '신청 내역은 저장되지만 실제 공간 예약과 결제는 이루어지지 않습니다.',
    '여행상품' => '신청 내역은 저장되지만 실제 여행 예약과 결제는 이루어지지 않습니다.',
    default => '신청 내역은 저장되지만 실제 예약과 결제는 이루어지지 않습니다.',
};
?><p class="catalog-notice"><?=e($serviceNotice)?> 표시된 금액은 안내용입니다.</p>
<?php if($offer):?>
<article class="offer-detail"><div>
<?php if($asset=offer_media_id((int)$offer['id'])):?><?=site_media_image($asset,'offer-hero',true,'(max-width: 800px) 100vw, 65vw')?><?php else:?><img class="offer-hero" src="/assets/images/<?=e(offer_image($offer['kind'],(int)$offer['id'],$offer['title']))?>" alt="<?=e($offer['title'])?>의 이용 공간"><?php endif;?>
<span class="category"><?=e($offer['kind'])?></span><h2><?=e($offer['title'])?></h2><p class="article-lead"><?=e($offer['summary'])?></p><div class="article-body"><?=nl2br(e($offer['description']))?></div><?php if(in_array((int)$offer['id'],[27,29],true)):?><p><a class="button button-outline" href="/service.php?topic=<?=(int)$offer['id']===27?'airport-class':'meeting-a'?>">프로그램·공간 상세 안내 →</a></p><?php endif;?>
<?php if($parking):?>
<section class="info-box"><h3>주차구역과 이용 동선</h3><p><strong><?=e($parking['name'])?></strong> · <?=e($offer['location'])?></p><p><?=e($parking['directions'])?></p></section>
<section class="service-section"><h3>신청 순서</h3><ol class="journey-steps"><li><span>01</span><div><strong>일정·차종 선택</strong><p>입차·출차 예정 시각을 1시간 단위로 선택합니다. 한 번에 차량 1대를 신청합니다.</p></div></li><li><span>02</span><div><strong>요금·신청 가능 수량 확인</strong><p>선택 기간 전체의 신청 가능 수량과 안내 요금을 확인합니다. 확인 이후에도 접수 직전에 다시 검사합니다.</p></div></li><li><span>03</span><div><strong>접수·내역 확인</strong><p>일반 이용자 계정으로 접수하고 나의 신청에서 확인합니다. 입차 예정 시각 전까지 취소할 수 있습니다.</p></div></li></ol></section>
<section class="service-section"><h3>요금 안내</h3><div class="table-wrap"><table><tbody><tr><th scope="row">일반 승용차</th><td>최초 30분 무료, 이후 15분당 500원</td></tr><tr><th scope="row">24시간당 상한</th><td><?=number_format($parking['daily_cap'])?>원</td></tr><tr><th scope="row">경형</th><td>산정 요금의 50% 적용</td></tr><tr><th scope="row">가능 기간</th><td>현재 이후부터 90일 이내 · 한 번에 최대 30일</td></tr><tr><th scope="row">취소</th><td>입차 예정 시각 전 본인 취소 가능</td></tr></tbody></table></div><p class="muted">24시간을 넘으면 24시간 단위 상한과 남은 시간의 요금을 합산합니다.</p></section>
<?php endif;?>
</div><aside class="booking-panel">
<h3><?=$parking?'주차 신청':'이용 정보'?></h3><p><?=e($offer['location'])?></p><strong class="price"><?=number_format($parking?$parking['daily_cap']:$offer['price'])?>원 <small>/ <?=$parking?'24시간당 상한':'안내 기준금액'?></small></strong>
<?php if($parking):?>
<?php if($quoteError):?><div class="form-error" role="alert"><?=e($quoteError)?></div><?php endif;?>
<form class="service-form" method="get" action="/reservations/">
<input type="hidden" name="id" value="<?=$offer['id']?>"><input type="hidden" name="quote" value="1">
<label for="entry_at">입차 예정 시각</label><input id="entry_at" name="entry_at" type="datetime-local" step="3600" required min="<?=date('Y-m-d\TH:00',strtotime('+1 hour'))?>" max="<?=date('Y-m-d\TH:00',strtotime('+90 days'))?>" value="<?=e($entry)?>">
<label for="exit_at">출차 예정 시각</label><input id="exit_at" name="exit_at" type="datetime-local" step="3600" required min="<?=date('Y-m-d\TH:00',strtotime('+1 hour'))?>" max="<?=date('Y-m-d\TH:00',strtotime('+90 days'))?>" value="<?=e($exit)?>">
<label for="vehicle_type">차종</label><select id="vehicle_type" name="vehicle_type"><option value="standard" <?=$vehicle==='standard'?'selected':''?>>일반 승용차</option><option value="compact" <?=$vehicle==='compact'?'selected':''?>>경형 (50% 할인)</option></select>
<p class="muted">1시간 단위 · 차량 1대 · 시각은 한국 표준시 기준입니다.</p><button class="button button-outline">요금·가능 여부 확인</button></form>
<?php if($quote):?>
<section class="info-box" aria-label="선택한 주차 일정의 요금과 신청 수량"><h3>선택 일정 확인</h3><p><?=e($period['start']->format('Y.m.d H:i'))?><br>~ <?=e($period['end']->format('Y.m.d H:i'))?> (<?=$quote['hours']?>시간)</p><p><?=e(parking_vehicle_label($vehicle))?> · 1대</p><strong class="price"><?=number_format($quote['fee'])?>원</strong><p>전체 기간의 최소 신청 가능 수량: <strong><?=$quote['remaining']?>대</strong></p><p class="muted">조회 시점의 수량이며 접수 시 다시 확인합니다.</p></section>
<?php if($quote['remaining']>0 && ($current=user()) && $current['role']==='VISITOR'):?>
<form class="service-form" method="post" action="/reservations/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="parking_create"><input type="hidden" name="offer_id" value="<?=$offer['id']?>"><input type="hidden" name="entry_at" value="<?=e($entry)?>"><input type="hidden" name="exit_at" value="<?=e($exit)?>"><input type="hidden" name="vehicle_type" value="<?=e($vehicle)?>"><input type="hidden" name="request_key" value="<?=bin2hex(random_bytes(32))?>"><label><input type="checkbox" name="acknowledge" value="1" required> 위 신청 안내를 확인했습니다.</label><button class="button">위 일정으로 신청</button></form>
<?php elseif($quote['remaining']===0):?><p class="form-error" role="status">선택한 시간의 신청 수량이 마감되었습니다. 다른 시간 또는 구역을 선택해 주세요.</p>
<?php elseif(user()):?><p class="muted">신청은 일반 이용자 계정으로 이용할 수 있습니다. 업무 계정에서 로그아웃한 뒤 일반 이용자로 로그인해 주세요.</p>
<?php else:?><p class="muted">신청은 일반 이용자 계정으로 이용할 수 있습니다.</p><a class="button" href="/login.php?next=<?=urlencode($_SERVER['REQUEST_URI']??'/reservations/')?>">로그인 후 신청 계속하기</a><?php endif;?>
<?php endif;?>
<?php else:?>
<?php if(($current=user()) && $current['role']==='VISITOR'):?>
<form class="service-form" method="post" action="/reservations/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><input type="hidden" name="offer_id" value="<?=$offer['id']?>"><label for="visit_date">희망일</label><input id="visit_date" name="visit_date" type="date" required min="<?=date('Y-m-d')?>" max="<?=date('Y-m-d',strtotime('+90 days'))?>" value="<?=date('Y-m-d',strtotime('+1 day'))?>"><label for="quantity">신청 수량 (1~4)</label><input id="quantity" name="quantity" type="number" min="1" max="4" value="1" required><button class="button">신청 접수</button></form><p class="muted">일반 이용자 계정으로 신청할 수 있습니다. 하루 상품별 신청 가능 수량은 <?=$offer['capacity']?>개입니다.</p>
<?php elseif($current):?><p class="muted">신청은 일반 이용자 계정으로 이용할 수 있습니다. 업무 계정에서 로그아웃한 뒤 일반 이용자로 로그인해 주세요.</p>
<?php else:?><p class="muted">신청은 일반 이용자 계정으로 이용할 수 있습니다. 로그인 후 날짜와 수량을 선택해 주세요.</p><a class="button" href="/login.php?next=<?=urlencode($_SERVER['REQUEST_URI']??'/reservations/')?>">로그인 후 신청하기</a><?php endif;?>
<?php endif;?>
<p><a href="/account/reservations.php" class="inline-link">나의 신청 확인 →</a></p></aside></article>
<?php else:?>
<div class="list-tools"><p>상품 <strong><?=count($rows)?></strong>개</p><form class="search-form"><input type="hidden" name="kind" value="<?=e($kind)?>"><label class="sr-only" for="q">상품 검색</label><input id="q" name="q" value="<?=e($q)?>" placeholder="상품명을 입력하세요"><button class="button">검색</button></form></div><div class="offer-grid"><?php foreach($rows as $i=>$o):?><a class="offer-card" href="?id=<?=$o['id']?>"><div class="offer-image offer-tint-<?=$i%3?>"><?php if($asset=offer_media_id((int)$o['id'])):?><?=site_media_image($asset,'',false,'(max-width: 640px) 100vw, 33vw')?><?php else:?><img src="/assets/images/<?=e(offer_image($o['kind'],(int)$o['id'],$o['title']))?>" alt="<?=e($o['title'])?>의 이용 공간" loading="lazy"><?php endif;?><span><?=e($o['kind'])?></span></div><div class="offer-copy"><small><?=e($o['location'])?></small><h3><?=e($o['title'])?></h3><p><?=e($o['summary'])?></p><strong><?=number_format($o['price'])?>원 <small><?=$o['kind']==='주차'?'24시간당 상한':'안내금액'?></small></strong></div></a><?php endforeach;?><?php if(!$rows):?><p class="empty">검색 결과가 없습니다.</p><?php endif;?></div>
<?php endif;?></main><?php page_footer(); ?>
