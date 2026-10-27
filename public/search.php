<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$q=limited_text($_GET['q']??'',80); $results=[];
if($q!=='') {
    foreach(site_content()['topics'] as $key=>$topic) { if(mb_stripos($topic['title'],$q)!==false) { $results[]=['안내',$topic['title'],'/service.php?topic='.$key]; } }
    foreach(query('SELECT id,title,category FROM public_posts WHERE title LIKE ? ORDER BY published_on DESC LIMIT 30',['%'.$q.'%'])->fetchAll() as $p) { $results[]=[$p['category'],$p['title'],'/information.php?id='.$p['id']]; }
    foreach(query('SELECT id,title FROM notices WHERE title LIKE ? ORDER BY published_at DESC LIMIT 20',['%'.$q.'%'])->fetchAll() as $p) { $results[]=['공지',$p['title'],'/notices.php?id='.$p['id']]; }
    foreach(query('SELECT id,title,kind FROM service_offers WHERE title LIKE ? OR kind LIKE ? ORDER BY id LIMIT 20',['%'.$q.'%','%'.$q.'%'])->fetchAll() as $p) { $results[]=['통합예약',$p['title'],'/reservations/?id='.$p['id']]; }
}
page_header('통합검색'); sub_hero('통합검색','공개 안내·소식·상품을 한 곳에서 찾아보세요.','이용안내');
?>
<main id="main" class="container content-section"><form class="search-form"><label class="sr-only" for="q">통합검색</label><input id="q" name="q" value="<?=e($q)?>" placeholder="무엇을 찾으시나요?" maxlength="80"><button class="button">검색</button></form><p class="search-summary"><?=$q!==''?'<strong>'.e($q).'</strong> 검색 결과 '.count($results).'건 (분류별 최대 20~30건 표시)':'공항 이용, 입찰, 주차 등 필요한 검색어를 입력해 주세요.'?></p><div class="search-results"><?php foreach($results as [$category,$title,$url]):?><a href="<?=e($url)?>"><span class="category"><?=e($category)?></span><h3><?=e($title)?></h3><p><?=e($url)?></p></a><?php endforeach;?><?php if($q!==''&&!$results):?><p class="empty">검색 결과가 없습니다.</p><?php endif;?></div></main><?php page_footer(); ?>
