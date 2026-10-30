<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/views/editorial.php';
require_once APP_ROOT.'/app/post_attachments.php';
require_once APP_ROOT.'/app/views/post-data-links.php';
$categories=public_categories(); $category=(string)($_GET['category']??'입찰'); if(!in_array($category,$categories,true)) { $category='입찰'; }
$q=limited_text($_GET['q']??'',100); $page=max(1,min(1000,(int)($_GET['page']??1))); $id=(int)($_GET['id']??0); $key=limited_text($_GET['key']??'',80);
$post=$id?query('SELECT * FROM public_posts WHERE id=?',[$id])->fetch():null;
if($key!=='') {
    $requested=editorial_feature($key);
    if(!$requested || !isset($requested['post_title'])) { abort_page(404,'자료를 찾을 수 없습니다','공개자료 목록에서 다시 확인해 주세요.'); }
    $post=query('SELECT * FROM public_posts WHERE title=? ORDER BY id LIMIT 1',[$requested['post_title']])->fetch();
}
if(($id||$key!=='')&&!$post) { abort_page(404,'자료를 찾을 수 없습니다','공개자료 목록을 확인해 주세요.'); }
if($post) { $category=$post['category']; }
$feature=$post?editorial_for_post($post):null;
$attachments=$post?public_post_attachments($post):[];
page_header('입찰·채용·정보공개','information');
sub_hero('열린 정보','공정한 기회와 투명한 정보로 함께 성장합니다.','입찰·채용·정보공개');
?>
<main id="main" class="container content-section">
<nav class="section-links" aria-label="공개자료 분류"><?php foreach($categories as $c):?><a <?=$c===$category?'class="selected" aria-current="page"':''?> href="?category=<?=urlencode($c)?>"><?=e($c)?></a><?php endforeach;?><a href="/notices.php">공지사항</a></nav>
<?php if($post):?>
<article class="notice-detail">
<div class="post-meta"><span class="category"><?=e($category)?></span><span class="badge"><?=e(public_post_status($post))?></span><span>게시일 <?=e($post['published_on'])?></span><?php if($post['closes_on']):?><span>안내 종료일 <?=e($post['closes_on'])?></span><?php endif;?></div>
<?php if($feature): render_editorial($feature); else:?>
<h2><?=e($post['title'])?></h2><div class="article-body"><?=nl2br(e($post['body']))?></div>
<?php if(str_contains($post['title'],'가족휴게공간')):?><section class="related-links"><h3>최신 시설 안내</h3><a class="button button-outline" href="/facilities.php?facility=F102">가족휴게실 위치·운영시간 →</a></section><?php endif;?>
<?php endif;?>
<?php if($attachments):?><section class="editorial-section" aria-labelledby="post-attachments"><h3 id="post-attachments">첨부파일</h3><ul class="editorial-downloads"><?php foreach($attachments as $attachment):?><li><a href="<?=e($attachment['path'])?>" download="<?=e($attachment['label'])?>"><?=icon('download',20)?> <span><?=e($attachment['label'])?></span><small><?=e($attachment['format'])?> · <?=number_format($attachment['size'])?> KB · 다운로드</small></a></li><?php endforeach;?></ul></section><?php endif;?>
<?php render_post_data_links($post);?>
<a class="button button-outline" href="?<?=e(http_build_query(['category'=>$category,'q'=>$q,'page'=>$page]))?>">목록으로</a></article>
<?php else:
$total=(int)query('SELECT COUNT(*) FROM public_posts WHERE category=? AND title LIKE ?',[$category,'%'.$q.'%'])->fetchColumn();
$pages=max(1,(int)ceil($total/10)); $page=min($page,$pages); $offset=($page-1)*10;
$rows=query('SELECT * FROM public_posts WHERE category=? AND title LIKE ? ORDER BY published_on DESC,id DESC LIMIT 10 OFFSET '.$offset,[$category,'%'.$q.'%'])->fetchAll();
$relatedByCategory=[
 '입찰'=>[['입찰 절차 안내','/service.php?topic=management-2-2'],['가족휴게공간 개선사업','/information.php?key=family-lounge-procurement']],
 '채용'=>[['채용공지','/service.php?topic=intro-4-5'],['채용정보','/service.php?topic=intro-4-6']],
 '정보공개'=>[['사전정보공표','/service.php?topic=disclosure-2-1'],['정보공개제도','/service.php?topic=disclosure-1-1']],
 '보도자료'=>[['보도자료실','/content.php?kind=press'],['공항 사진','/content.php?kind=photo']],
 '경영공시'=>[['경영공시 목차','/service.php?topic=management-1-1'],['경영공시 개요','/service.php?topic=management-1-2']],
 'ESG'=>[['ESG 경영','/section.php?id=esg'],['ESG 데이터','/service.php?topic=esg-5-1']],
 '안전알리미'=>[['공항 이용 안내','/airport.php'],['고객 문의','/customer/']],
 '공공데이터'=>[['공공데이터 소개','/service.php?topic=disclosure-3-1'],['항공통계','/service.php?topic=disclosure-5-1']],
 '사규'=>[['정관 및 사규','/service.php?topic=support-6-3'],['제개정 예정 사규','/service.php?topic=support-6-4']],
];
?>
<div class="editorial-type-index"><strong><?=e($category)?> 관련 안내</strong><div><?php foreach($relatedByCategory[$category]??[] as [$label,$url]):?><a href="<?=e($url)?>"><?=e($label)?> →</a><?php endforeach;?></div></div>
<div class="list-tools"><p><?=e($category)?> 자료 <strong><?=$total?></strong>건</p><form class="search-form"><input type="hidden" name="category" value="<?=e($category)?>"><label for="q" class="sr-only">공개자료 검색</label><input id="q" name="q" value="<?=e($q)?>" placeholder="제목으로 검색"><button class="button">검색</button></form></div>
<div class="table-wrap"><table><thead><tr><th scope="col">상태</th><th scope="col">제목</th><th scope="col">게시일</th><th scope="col">안내 종료일</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><span class="badge"><?=e(public_post_status($row))?></span></td><td><a class="table-title" href="?<?=e(http_build_query(['id'=>$row['id'],'category'=>$category,'q'=>$q,'page'=>$page]))?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td class="nowrap"><?=e($row['closes_on']??'—')?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4" class="empty">검색 결과가 없습니다.</td></tr><?php endif;?></tbody></table></div>
<nav class="pagination" aria-label="목록 페이지"><?php for($i=1;$i<=$pages;$i++):?><a <?=$i===$page?'aria-current="page" class="selected"':''?> href="?<?=e(http_build_query(['category'=>$category,'q'=>$q,'page'=>$i]))?>"><?=$i?></a><?php endfor;?></nav><section class="info-box"><h3>공개자료 이용 안내</h3><p>가상 공고와 절차 안내를 제공합니다. 실제 입찰 참가·지원서 제출·정보공개청구·전자결제는 접수하지 않습니다. 공개 첨부와 비공개 업체 보고서는 별도로 관리합니다.</p></section>
<?php endif;?></main><?php page_footer(); ?>
