<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/public_content.php';
require_once APP_ROOT.'/app/post_attachments.php';
$u=public_content_admin_required();
$id=(int)($_GET['id'] ?? 0);
$post=$id ? query('SELECT * FROM public_posts WHERE id=?',[$id])->fetch() : false;
if ($id && !$post) { abort_page(404,'자료를 찾을 수 없습니다','게시물 목록에서 다시 확인해 주세요.'); }
$q=limited_text($_GET['q'] ?? '',100);
$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
$page=max(1,(int)($_GET['page'] ?? 1));
$total=(int)query("SELECT COUNT(*) FROM public_posts WHERE title LIKE ? ESCAPE '!'",[$like])->fetchColumn();
$pages=max(1,(int)ceil($total/15)); $page=min($page,$pages); $offset=($page-1)*15;
$posts=query("SELECT id,category,title,published_on FROM public_posts WHERE title LIKE ? ESCAPE '!' ORDER BY published_on DESC,id DESC LIMIT 15 OFFSET ".$offset,[$like])->fetchAll();
$files=$post ? public_post_attachments($post) : [];
page_header('게시물 첨부 관리','portal',true); echo '<link rel="stylesheet" href="/assets/css/content-admin.css">'; sub_hero('게시물 첨부 관리','공개 게시물에 관련 문서를 추가합니다.','업무지원'); portal_nav('content');
?>
<main id="main" class="container portal-main">
<p><a class="button button-outline" href="/content-admin/">공개자료 관리로</a></p>
<?php if($post):?><section class="panel content-section"><h2><?=e($post['title'])?></h2><p><?=e($post['category'])?> · <?=e($post['published_on'])?> · <a href="/information.php?id=<?=$id?>">게시물 보기</a></p>
<h3>등록된 첨부파일</h3><?php if($files):?><ul class="editorial-downloads"><?php foreach($files as $file):?><li><a href="<?=e($file['path'])?>"><?=e($file['label'])?> <small><?=e($file['format'])?> · <?=number_format($file['size'])?> KB</small></a></li><?php endforeach;?></ul><?php else:?><p>등록된 첨부파일이 없습니다.</p><?php endif;?>
<form class="service-form" method="post" action="/content-admin/post-upload.php" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$id?>"><p><label for="attachment">첨부파일 추가 (PDF·DOCX, 2MB 이하)</label><input id="attachment" type="file" name="attachment" accept=".pdf,.docx" required></p><p>파일을 추가해도 기존 첨부파일은 유지됩니다.</p><button class="button" type="submit">첨부파일 등록</button></form></section><?php endif;?>
<section class="content-section"><div class="section-heading"><h2>공개 게시물</h2><p>전체 <?=number_format($total)?>건</p></div><form class="search-form" method="get"><label class="sr-only" for="q">게시물 제목 검색</label><input id="q" name="q" value="<?=e($q)?>" placeholder="제목으로 검색"><button class="button">검색</button></form><div class="table-wrap"><table><thead><tr><th>분류</th><th>제목</th><th>게시일</th></tr></thead><tbody><?php foreach($posts as $item):?><tr><td><?=e($item['category'])?></td><td><a class="table-title" href="?id=<?=(int)$item['id']?>"><?=e($item['title'])?></a></td><td><?=e($item['published_on'])?></td></tr><?php endforeach;?><?php if(!$posts):?><tr><td colspan="3" class="empty">검색 결과가 없습니다.</td></tr><?php endif;?></tbody></table></div><nav class="pagination" aria-label="게시물 목록 페이지"><?php for($i=1;$i<=$pages;$i++):?><a <?=$i===$page?'aria-current="page" class="selected"':''?> href="?<?=e(http_build_query(['q'=>$q,'page'=>$i]))?>"><?=$i?></a><?php endfor;?></nav></section>
</main><?php page_footer(); ?>
