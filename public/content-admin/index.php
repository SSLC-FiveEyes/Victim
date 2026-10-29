<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/public_content.php';
$u=public_content_admin_required();
$id=(int)($_GET['id'] ?? 0);
$row=$id ? query('SELECT * FROM public_content WHERE id=?',[$id])->fetch() : null;
if ($id && !$row) { abort_page(404,'자료를 찾을 수 없습니다','자료 목록을 확인해 주세요.'); }
$files=$row ? public_content_files($id) : [];
$items=query('SELECT id,kind,category,title,published_on,is_published FROM public_content ORDER BY updated_at DESC,id DESC')->fetchAll();
$types=public_content_kinds();
$requestedKind=is_string($_GET['kind']??null)?$_GET['kind']:'';
$selectedKind=$row['kind']??(isset($types[$requestedKind])?$requestedKind:'');
page_header('공개자료 관리','portal',true); echo '<link rel="stylesheet" href="/assets/css/content-admin.css">'; sub_hero('공개자료 관리','가상 공사의 간행물, 사진과 소식을 등록하고 관리합니다.','업무지원'); portal_nav('content');
?>
<main id="main" class="container portal-main">
<p><a class="button button-outline" href="/content-admin/posts.php">공개 게시물 첨부 관리 →</a></p>
<section class="panel content-section content-management"><div class="section-heading"><div><h2><?=$row?'자료 수정':'자료 등록'?></h2><p>가상 자료만 올려 주세요. 표지·사진과 첨부자료는 각각 2MB 이하입니다.</p></div><?php if($row):?><a class="button button-outline" href="/content-admin/">새 자료 등록</a><?php endif;?></div>
<form class="service-form" method="post" action="/content-admin/action.php" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=e($id)?>"><input type="hidden" name="action" value="save">
<p><label for="kind">자료 유형</label><select id="kind" name="kind"><?php foreach($types as $value=>$label):?><option value="<?=e($value)?>" <?=$selectedKind===$value?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></p>
<p><label for="category">분류</label><input id="category" name="category" maxlength="80" required value="<?=e($row['category']??'')?>" placeholder="예: 매거진, 브로슈어, 공항 풍경"></p>
<p><label for="title">제목</label><input id="title" name="title" maxlength="200" required value="<?=e($row['title']??'')?>"></p>
<p><label for="body">내용</label><textarea id="body" name="body" rows="8" maxlength="20000" required><?=e($row['body']??'')?></textarea></p>
<p><label for="published_on">게시일</label><input id="published_on" name="published_on" type="date" required value="<?=e($row['published_on']??date('Y-m-d'))?>"></p>
<p><label for="cover">표지 또는 사진 (JPG·PNG·WebP)</label><input id="cover" type="file" name="cover" accept=".jpg,.jpeg,.png,.webp"></p>
<p><label for="attachment">첨부자료 (PDF·DOCX·TXT)</label><input id="attachment" type="file" name="attachment" accept=".pdf,.docx,.txt"></p>
<?php if($files):?><p>현재 파일: <?php foreach($files as $file):?><a href="/content-file.php?id=<?=$file['id']?>"><?=e($file['original_filename'])?></a> <?php endforeach;?> · 같은 종류의 파일을 선택하면 교체됩니다.</p><?php endif;?>
<p><label><input type="checkbox" name="is_published" value="1" <?=!empty($row['is_published'])?'checked':''?>> 공개하기</label></p><button class="button" type="submit">자료 저장</button>
</form>
<?php if($row):?><form method="post" action="/content-admin/action.php" class="remove-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=e($id)?>"><input type="hidden" name="action" value="delete"><button class="button button-outline" type="submit">이 자료 삭제</button></form><?php endif;?></section>
<section class="content-section"><div class="section-heading"><h2>등록 자료</h2><p>전체 <?=count($items)?>건</p></div><div class="table-wrap"><table><thead><tr><th>유형</th><th>제목</th><th>게시일</th><th>공개 상태</th></tr></thead><tbody><?php foreach($items as $item):?><tr><td><?=e($types[$item['kind']]??$item['kind'])?></td><td><a class="table-title" href="?id=<?=$item['id']?>"><?=e($item['title'])?></a><small class="table-sub"><?=e($item['category'])?></small></td><td><?=e($item['published_on'])?></td><td><?=$item['is_published']?'공개':'비공개'?></td></tr><?php endforeach;?><?php if(!$items):?><tr><td colspan="4" class="empty">등록된 자료가 없습니다.</td></tr><?php endif;?></tbody></table></div></section></main><?php page_footer(); ?>
