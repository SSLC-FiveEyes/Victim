<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$category=limited_text(is_string($_GET['category']??'')?($_GET['category']??''):'',80);
$q=limited_text(is_string($_GET['q']??'')?($_GET['q']??''):'',100);
$id=(int)($_GET['id']??0);
$item=$id?query('SELECT * FROM news_videos WHERE id=? AND is_published=1',[$id])->fetch():null;
if($id && !$item) abort_page(404,'영상을 찾을 수 없습니다','영상 목록에서 다시 확인해 주세요.');
$base='/service.php?topic=news-3-1';
$rawPage=$_GET['page']??'1';
$returnPage=is_string($rawPage) && preg_match('/\A[0-9]{1,4}\z/D',$rawPage)?max(1,min(1000,(int)$rawPage)):1;
$return=$base.($category!==''?'&category='.rawurlencode($category):'').($q!==''?'&q='.rawurlencode($q):'');
$returnWithPage=$return.($returnPage>1?'&page='.$returnPage:'');
page_header('동영상','news');sub_hero('동영상','공항의 공간과 사람들의 이야기를 만나보세요','뉴스·소식');
?>
<main id="main" class="container content-section public-content">
<nav class="content-toplinks" aria-label="뉴스·소식 바로가기"><a href="/service.php?topic=news-1-1">보도자료</a><a href="/service.php?topic=news-2-1">간행물</a><a aria-current="page" href="<?=e($base)?>">동영상</a><a href="/service.php?topic=news-3-2">사진</a><a href="/service.php?topic=news-4-1">안전알리미</a></nav>
<?php if($item): ?>
<article class="content-detail"><div class="content-detail-heading"><span class="content-category"><?=e($item['category'])?></span><h2><?=e($item['title'])?></h2><p>하늘공항공사 · <?=e($item['published_on'])?></p></div>
<video class="news-video-player" controls preload="metadata" playsinline poster="/assets/images/<?=e($item['cover_filename'])?>"><source src="/news-video-file.php?id=<?=(int)$item['id']?>" type="video/mp4"><track kind="captions" srclang="ko" label="한국어 자막" src="/news-video-file.php?id=<?=(int)$item['id']?>&amp;kind=captions" default>이 브라우저는 동영상 재생을 지원하지 않습니다.</video>
<div class="content-detail-body"><p><?=nl2br(e($item['body']))?></p><p>사진과 자막으로 구성된 영상입니다. 음성은 제공되지 않습니다.</p><h3>영상 내용</h3><p><?=nl2br(e($item['transcript']))?></p></div>
<div class="content-attachment"><strong>영상 자료</strong><a href="/news-video-file.php?id=<?=(int)$item['id']?>&amp;download=1" download><?=icon('download',18)?> 동영상 다운로드 (MP4)</a> <a href="/news-video-file.php?id=<?=(int)$item['id']?>&amp;kind=captions" download>자막 다운로드 (VTT)</a></div><div class="content-detail-actions"><a class="button button-outline" href="<?=e($returnWithPage)?>">목록으로</a></div></article>
<?php else:
$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
$where="is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";$args=[$like,$like];
if($category!==''){$where.=' AND category=?';$args[]=$category;}
$categories=query('SELECT DISTINCT category FROM news_videos WHERE is_published=1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$total=(int)query('SELECT COUNT(*) FROM news_videos WHERE '.$where,$args)->fetchColumn();
$page=$returnPage;$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);$offset=($page-1)*12;
$rows=query('SELECT * FROM news_videos WHERE '.$where.' ORDER BY published_on DESC,id DESC LIMIT 12 OFFSET '.$offset,$args)->fetchAll(); ?>
<div class="content-title-row"><div><span class="eyebrow">HANEUL AIRPORT CORPORATION</span><h2>동영상</h2><p>공항의 공간과 사람들의 이야기를 만나보세요</p></div><span class="content-count">총 <strong><?=$total?></strong>건</span></div>
<nav class="content-filters" aria-label="영상 분류"><a <?=$category===''?'aria-current="page"':''?> href="<?=e($base.($q!==''?'&q='.rawurlencode($q):''))?>">전체</a><?php foreach($categories as $cat):?><a <?=$category===$cat?'aria-current="page"':''?> href="<?=e($base.'&'.http_build_query(['category'=>$cat,'q'=>$q]))?>"><?=e($cat)?></a><?php endforeach;?></nav>
<form class="content-search" method="get" action="/service.php" role="search"><input type="hidden" name="topic" value="news-3-1"><?php if($category!==''):?><input type="hidden" name="category" value="<?=e($category)?>"><?php endif;?><label for="video-search" class="sr-only">영상 검색</label><input id="video-search" type="search" name="q" value="<?=e($q)?>" maxlength="100" placeholder="제목 또는 내용 검색"><button class="button"><?=icon('search',17)?> 검색</button></form>
<div class="content-card-grid photo-grid"><?php foreach($rows as $row):?><a class="content-card" href="<?=e($returnWithPage.'&id='.(int)$row['id'])?>"><div class="content-card-image"><img src="/assets/images/<?=e($row['cover_filename'])?>" alt="" loading="lazy"></div><div class="content-card-text"><span class="content-category"><?=e($row['category'])?> · 영상</span><h3><?=e($row['title'])?></h3><p><?=e($row['body'])?></p><time><?=e($row['published_on'])?></time></div></a><?php endforeach;?></div>
<?php if(!$rows):?><p class="empty">등록된 영상이 없거나 검색 결과가 없습니다.</p><?php endif;?>
<?php if($pages>1):?><nav class="pagination" aria-label="영상 목록 페이지"><?php for($i=1;$i<=$pages;$i++):?><a <?=$i===$page?'aria-current="page" class="selected"':''?> href="<?=e($return.'&page='.$i)?>"><?=$i?></a><?php endfor;?></nav><?php endif;?>
<?php endif;?></main><?php page_footer(); ?>
