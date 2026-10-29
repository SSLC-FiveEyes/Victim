<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/public_content.php';
$kinds=[
 'publication'=>['간행물','소식지와 안내서로 만나는 하늘공항의 이야기','news'],
 'photo'=>['사진','공항의 풍경과 현장 속 순간을 만나보세요','news'],
 'notice'=>['공지사항','공항 이용과 기관 소식을 알려드립니다','participation'],
 'press'=>['보도자료','하늘공항공사의 새로운 소식을 전합니다','news'],
 'form'=>['서식자료실','업무에 필요한 예시 서식을 제공합니다','participation'],
];
$kind=$contentKind??(string)($_GET['kind']??'publication');
if(!isset($kinds[$kind])) { abort_page(404,'자료를 찾을 수 없습니다','메뉴에서 필요한 자료를 선택해 주세요.'); }
[$title,$subtitle,$section]=$kinds[$kind];
$id=(int)($_GET['id']??0); $category=limited_text($_GET['category']??'',80); $q=limited_text($_GET['q']??'',100);
$item=$id?query('SELECT * FROM public_content WHERE id=? AND kind=? AND is_published=1',[$id,$kind])->fetch():null;
if($id&&!$item) { abort_page(404,'자료를 찾을 수 없습니다','공개 자료 목록에서 다시 확인해 주세요.'); }
$base='/content.php?kind='.rawurlencode($kind);
$listState=[];
if ($category!=='') { $listState['category']=$category; }
if ($q!=='') { $listState['q']=$q; }
$rawPage=$_GET['page']??'1';
if (is_string($rawPage) && preg_match('/\A[0-9]{1,4}\z/D',$rawPage) && (int)$rawPage>1) { $listState['page']=min(1000,(int)$rawPage); }
$listUrl=$base.($listState?'&'.http_build_query($listState):'');
page_header($title,$section); sub_hero($title,$subtitle,$section==='news'?'뉴스·소식':'고객참여');
?>
<main id="main" class="container content-section public-content">
<nav class="content-toplinks" aria-label="자료실 바로가기"><a <?=$kind==='press'?'aria-current="page"':''?> href="/content.php?kind=press">보도자료</a><a <?=$kind==='publication'?'aria-current="page"':''?> href="/content.php?kind=publication">간행물</a><a href="/service.php?topic=news-3-1">동영상</a><a <?=$kind==='photo'?'aria-current="page"':''?> href="/content.php?kind=photo">사진</a><a href="/service.php?topic=news-4-1">안전알리미</a><a <?=$kind==='notice'?'aria-current="page"':''?> href="/content.php?kind=notice">공지사항</a><a <?=$kind==='form'?'aria-current="page"':''?> href="/content.php?kind=form">서식자료실</a></nav>
<?php if($item):
$files=query('SELECT id,purpose,original_filename,mime_type,file_size FROM public_content_files WHERE content_id=? ORDER BY id',[$id])->fetchAll();
$cover=null; $attachments=[]; foreach($files as $file) { if($file['purpose']==='cover') $cover=$file; elseif($file['purpose']==='attachment') $attachments[]=$file; }
?>
<article class="content-detail"><div class="content-detail-heading"><span class="content-category"><?=e($item['category'])?></span><h2><?=e($item['title'])?></h2><p>하늘공항공사 <span aria-hidden="true">·</span> <?=e($item['published_on'])?></p></div>
<?php if($cover):?><div class="content-detail-media <?=$kind==='publication'?'is-cover':''?>"><img src="/content-file.php?id=<?=(int)$cover['id']?>" alt="<?=e($item['title'])?> <?=$kind==='photo'?'이미지':'표지'?>"></div><?php endif;?>
<div class="content-detail-body"><p><?=nl2br(e($item['body']))?></p></div>
<?php if($kind==='photo' && $cover):?><div class="content-attachment"><strong>사진 파일</strong><a href="/content-file.php?id=<?=(int)$cover['id']?>" download="<?=e($cover['original_filename'])?>"><?=icon('download',18)?> <?=e($cover['original_filename'])?> <span>(<?=number_format((int)$cover['file_size']/1024,1)?> KB)</span></a></div><?php endif;?>
<?php if($attachments):?><div class="content-attachment"><strong>첨부파일</strong><ul><?php foreach($attachments as $attachment):?><li><a href="/content-file.php?id=<?=(int)$attachment['id']?>" download="<?=e($attachment['original_filename'])?>"><?=icon('download',18)?> <?=e($attachment['original_filename'])?> <span>(<?=number_format((int)$attachment['file_size']/1024,1)?> KB)</span></a></li><?php endforeach;?></ul></div><?php endif;?>
<div class="content-detail-actions"><a class="button button-outline" href="<?=e($listUrl)?>">목록으로</a></div></article>
<?php else:
$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
if ($kind==='notice') {
    // Keep both historic URLs while treating old notices and new public content as one board.
    $categories=query("SELECT category FROM public_content WHERE kind='notice' AND is_published=1 UNION SELECT category FROM notices ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    $modernWhere="kind='notice' AND is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $legacyWhere="(title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $modernArgs=[$like,$like]; $legacyArgs=[$like,$like];
    if ($category!=='') { $modernWhere.=' AND category=?'; $legacyWhere.=' AND category=?'; $modernArgs[]=$category; $legacyArgs[]=$category; }
    $union="SELECT p.id,p.category,p.title,p.published_on,0 AS is_pinned,'content' AS source, (SELECT f.id FROM public_content_files f WHERE f.content_id=p.id AND f.purpose='attachment' LIMIT 1) AS attachment_id FROM public_content p WHERE ".$modernWhere.
        " UNION ALL SELECT id,category,title,DATE(published_at) AS published_on,is_pinned,'legacy' AS source,NULL AS attachment_id FROM notices WHERE ".$legacyWhere;
    $args=array_merge($modernArgs,$legacyArgs);
    $total=(int)query('SELECT COUNT(*) FROM ('.$union.') AS combined_notices',$args)->fetchColumn();
    $page=max(1,min(1000,(int)($_GET['page']??1)));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);$offset=($page-1)*12;
    $rows=query('SELECT * FROM ('.$union.') AS combined_notices ORDER BY is_pinned DESC,published_on DESC,id DESC,source ASC LIMIT 12 OFFSET '.$offset,$args)->fetchAll();
} elseif ($kind==='press') {
    // Show both sources together while preserving each original detail address.
    $categories=query("SELECT category FROM public_content WHERE kind='press' AND is_published=1 UNION SELECT category FROM public_posts WHERE category='보도자료' ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
    $modernWhere="kind='press' AND is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $legacyWhere="category='보도자료' AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $modernArgs=[$like,$like]; $legacyArgs=[$like,$like];
    if ($category!=='') { $modernWhere.=' AND category=?'; $legacyWhere.=' AND category=?'; $modernArgs[]=$category; $legacyArgs[]=$category; }
    $union="SELECT p.id,p.category,p.title,p.published_on,0 AS is_pinned,'content' AS source, (SELECT f.id FROM public_content_files f WHERE f.content_id=p.id AND f.purpose='attachment' LIMIT 1) AS attachment_id FROM public_content p WHERE ".$modernWhere.
        " UNION ALL SELECT p.id,p.category,p.title,p.published_on,0 AS is_pinned,'legacy' AS source, (SELECT f.id FROM public_post_files f WHERE f.post_id=p.id LIMIT 1) AS attachment_id FROM public_posts p WHERE ".$legacyWhere;
    $args=array_merge($modernArgs,$legacyArgs);
    $total=(int)query('SELECT COUNT(*) FROM ('.$union.') AS combined_press',$args)->fetchColumn();
    $page=max(1,min(1000,(int)($_GET['page']??1)));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);$offset=($page-1)*12;
    $rows=query('SELECT * FROM ('.$union.') AS combined_press ORDER BY published_on DESC,id DESC,source ASC LIMIT 12 OFFSET '.$offset,$args)->fetchAll();
} else {
    $categories=query('SELECT DISTINCT category FROM public_content WHERE kind=? AND is_published=1 ORDER BY category',[$kind])->fetchAll(PDO::FETCH_COLUMN);
    $where="kind=? AND is_published=1 AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')"; $args=[$kind,$like,$like];
    if($category!=='') { $where.=' AND category=?'; $args[]=$category; }
    $total=(int)query('SELECT COUNT(*) FROM public_content WHERE '.$where,$args)->fetchColumn();
    $page=max(1,min(1000,(int)($_GET['page']??1)));$pages=max(1,(int)ceil($total/12));$page=min($page,$pages);$offset=($page-1)*12;
    $rows=query("SELECT p.*, (SELECT id FROM public_content_files f WHERE f.content_id=p.id AND f.purpose='cover' LIMIT 1) cover_id, (SELECT id FROM public_content_files f WHERE f.content_id=p.id AND f.purpose='attachment' LIMIT 1) attachment_id FROM public_content p WHERE ".$where.' ORDER BY published_on DESC,id DESC LIMIT 12 OFFSET '.$offset,$args)->fetchAll();
}
?>
<div class="content-title-row"><div><span class="eyebrow">HANEUL AIRPORT CORPORATION</span><h2><?=e($title)?></h2><p><?=e($subtitle)?></p></div><span class="content-count">총 <strong><?=$total?></strong>건</span></div>
<?php if($kind==='notice' && can_manage_public_content(user())):?><p><a class="button" href="/content-admin/?kind=notice">공지사항 작성</a></p><?php endif;?>
<nav class="content-filters" aria-label="자료 분류"><a <?=$category===''?'aria-current="page"':''?> href="<?=e($base.($q!==''?'&q='.rawurlencode($q):''))?>">전체</a><?php foreach($categories as $cat):?><a <?=$category===$cat?'aria-current="page"':''?> href="<?=e($base.'&'.http_build_query(['category'=>$cat,'q'=>$q]))?>"><?=e($cat)?></a><?php endforeach;?></nav>
<form class="content-search" method="get" action="/content.php" role="search"><input type="hidden" name="kind" value="<?=e($kind)?>"><?php if($category!==''):?><input type="hidden" name="category" value="<?=e($category)?>"><?php endif;?><label for="content-search" class="sr-only">자료 검색</label><input id="content-search" type="search" name="q" value="<?=e($q)?>" maxlength="100" placeholder="제목 또는 내용 검색"><button class="button"><?=icon('search',17)?> 검색</button></form>
<?php if(in_array($kind,['publication','photo'],true)):?><div class="content-card-grid <?=$kind==='publication'?'publication-grid':'photo-grid'?>"><?php foreach($rows as $row):?><a class="content-card" href="<?=e($base.'&id='.$row['id'].($listState?'&'.http_build_query($listState):''))?>"><div class="content-card-image"><?php if($row['cover_id']):?><img src="/content-file.php?id=<?=(int)$row['cover_id']?>" alt="" loading="lazy"><?php else:?><span>HANEUL AIRPORT</span><?php endif;?></div><div class="content-card-text"><span class="content-category"><?=e($row['category'])?></span><h3><?=e($row['title'])?></h3><p><?=e($row['body'])?></p><time><?=e($row['published_on'])?></time></div></a><?php endforeach;?></div><?php else:?><div class="table-wrap content-board"><table><thead><tr><th scope="col">분류</th><th scope="col">제목</th><th scope="col">첨부</th><th scope="col">등록일</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=e($row['category'])?></td><td><a class="table-title" href="<?=e(($row['source']??'')==='legacy' ? ($kind==='notice' ? '/notices.php?id=' : '/information.php?id=').(int)$row['id'] : $base.'&id='.(int)$row['id'].($listState?'&'.http_build_query($listState):''))?>"><?php if(!empty($row['is_pinned'])):?><span class="pin">공지</span><?php endif;?><?=e($row['title'])?></a></td><td><?=$row['attachment_id']?icon('file',18):'—'?></td><td class="nowrap"><?=e($row['published_on'])?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?>
<?php if(!$rows):?><p class="empty">등록된 자료가 없거나 검색 결과가 없습니다.</p><?php endif;?>
<?php if($pages>1):?><nav class="pagination" aria-label="목록 페이지"><?php for($i=1;$i<=$pages;$i++):?><a <?=$i===$page?'aria-current="page" class="selected"':''?> href="<?=e($base.'&'.http_build_query(['category'=>$category,'q'=>$q,'page'=>$i]))?>"><?=$i?></a><?php endfor;?></nav><?php endif;?>
<?php endif;?></main><?php page_footer(); ?>
