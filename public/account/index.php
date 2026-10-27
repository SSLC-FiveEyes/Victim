<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/customer.php';
$u=customer_user(); if($u['role']==='STAFF') { redirect_to('/customer/tickets.php'); }
$counts=query('SELECT status,COUNT(*) n FROM customer_tickets WHERE user_id=? GROUP BY status',[$u['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
page_header('나의 이용내역','customer'); sub_hero('나의 이용내역','문의 접수부터 답변 확인까지, 나에게 필요한 서비스를 이어갑니다.','고객참여');
?>
<main id="main" class="container content-section"><div class="welcome-row"><div><span class="eyebrow">MY HANEUL</span><h2><?=e($u['full_name'])?>님, 반갑습니다.</h2><p>내가 작성한 문의와 답변은 본인만 확인할 수 있습니다.</p></div><a class="button" href="/customer/tickets.php?new=1">문의 작성 <?=icon('arrow',18)?></a></div><div class="audience-grid"><a class="audience-card" href="/account/reservations.php"><span class="eyebrow">MY RESERVATIONS</span><h3>나의 신청 내역</h3><p>항공권·주차·문화활동 등 가상 신청을 조회하고 취소할 수 있습니다.</p><span class="inline-link">신청 확인 →</span></a><a class="audience-card" href="/customer/tickets.php"><span class="eyebrow">MY INQUIRIES</span><h3>나의 고객의 소리</h3><p>접수 <?=array_sum($counts)?>건 · 답변 완료 <?= (int)($counts['ANSWERED']??0)?>건</p><span class="inline-link">문의·답변 확인 →</span></a><a class="audience-card" href="/airport.php"><span class="eyebrow">TRAVEL GUIDE</span><h3>다음 이용을 준비하세요</h3><p>출발·도착 예시, 교통·시설 안내를 한 곳에서 확인하세요.</p><span class="inline-link">공항이용 안내 →</span></a></div></main><?php page_footer(); ?>
