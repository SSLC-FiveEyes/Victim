<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/customer.php';
$current=user(); $staff=$current&&$current['role']==='STAFF';
page_header('고객참여','customer');
sub_hero('고객참여','여러분의 목소리로 더 편안한 공항을 만듭니다.','고객참여');
?>
<main id="main" class="container content-section">
<div class="section-heading"><div><span class="eyebrow">WE LISTEN TO YOU</span><h2>이용 전에도, 다녀간 후에도.</h2><p>궁금한 점과 개선이 필요한 점을 알려 주세요.</p></div></div>
<div class="audience-grid">
<?php if($staff):?><a class="audience-card" href="/customer/tickets.php"><?=icon('file',32)?><h3>담당 부서 문의 처리</h3><p>현재 부서에 접수된 문의를 조회하고 답변합니다.</p><span class="inline-link">담당 문의 확인 →</span></a><?php else:?><a class="audience-card" href="/customer/tickets.php?new=1"><?=icon('file',32)?><h3>고객의 소리 작성</h3><p>시설 불편, 주차·교통, 이용 문의를 접수하세요. 일반 이용자 계정으로 로그인 후 작성합니다.</p><span class="inline-link">문의 접수 →</span></a><?php endif;?>
<a class="audience-card" href="/customer/board.php"><?=icon('file',32)?><h3>고객의 소리 게시판</h3><p>공개된 문의와 담당 부서의 답변을 살펴보세요.</p><span class="inline-link">공개 문의 보기 →</span></a>
<a class="audience-card" href="/customer/tickets.php"><?=icon('user',32)?><h3><?=$staff?'담당 문의·답변':'나의 문의·답변'?></h3><p>제목·접수번호로 찾고 처리 상태별로 확인하세요.</p><span class="inline-link">처리 현황 확인 →</span></a>
<a class="audience-card" href="#faq"><?=icon('check',32)?><h3>자주 묻는 질문</h3><p>회원가입, 문의·답변, 가상 예약의 이용 범위를 먼저 확인해 보세요.</p><span class="inline-link">질문·답변 확인 →</span></a>
</div>
<section class="info-box"><h3>문의 처리 안내</h3><p>분야별 담당 부서가 접수 내용을 확인하고 답변합니다. 공개를 선택한 문의와 답변은 누구나 볼 수 있으며, 비밀글은 작성자와 담당 부서 직원만 열람합니다. 실제 개인정보나 긴급 신고는 입력하지 마세요.</p></section>
<section id="faq"><h2>자주 묻는 질문</h2><div class="faq-list"><?php foreach(customer_faqs() as $faq):?><details><summary><?=e($faq['question'])?></summary><p><?=e($faq['answer'])?></p><?php foreach($faq['links']??[] as [$label,$url]):?><a class="inline-link" href="<?=e($url)?>"><?=e($label)?> →</a> <?php endforeach;?></details><?php endforeach;?></div></section>
</main><?php page_footer(); ?>
