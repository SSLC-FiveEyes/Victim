<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/post_attachments.php';

/** Only published public catalog entries are displayed; partner files are never queried. */
function render_support_documents(array $keys): void {
    $marks=implode(',',array_fill(0,count($keys),'?'));
    $rows=query("SELECT p.id,p.title,p.published_on,f.id AS file_id,f.mime_type,f.original_filename FROM public_content p LEFT JOIN public_content_files f ON f.content_id=p.id AND f.purpose='attachment' WHERE p.kind='form' AND p.is_published=1 AND p.seed_key IN ($marks) ORDER BY p.published_on DESC,p.id DESC",$keys)->fetchAll();
    ?>
<section class="guide-block support-documents" aria-labelledby="support-documents-heading"><h3 id="support-documents-heading">관련 자료와 서식</h3><p>업무 안내와 확인에 필요한 자료를 살펴보고 첨부파일을 내려받을 수 있습니다.</p>
<?php if($rows):?><div class="table-wrap guide-table"><table><caption class="sr-only">업무지원 관련 자료와 서식</caption><thead><tr><th scope="col">자료명</th><th scope="col">등록일</th><th scope="col">첨부파일</th></tr></thead><tbody><?php foreach($rows as $row):?><tr class="support-document-row"><td><a class="table-title" href="/content.php?kind=form&amp;id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?php if($row['file_id']):?><a href="/content-file.php?id=<?=(int)$row['file_id']?>" download="<?=e($row['original_filename'])?>" aria-label="<?=e($row['title'])?> 다운로드"><?=e($row['mime_type']==='application/pdf'?'PDF':'DOCX')?> 다운로드</a><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p>등록된 관련 자료가 없습니다.</p><?php endif;?>
<a class="button button-outline" href="/content.php?kind=form">서식자료실 전체 보기 →</a></section>
<?php }

/** Search uses escaped LIKE and a fixed category; files remain associated with public posts only. */
function render_support_board(string $topic,string $category): void {
    $raw=$_GET['q']??''; $q=limited_text(is_string($raw)?$raw:'',100);
    $rawPage=$_GET['page']??'1'; $page=1;
    if(is_string($rawPage) && preg_match('/\A[0-9]+\z/D',$rawPage)) { $digits=ltrim($rawPage,'0'); $page=strlen($digits)>8?PHP_INT_MAX:(int)$digits; }
    $page=max(1,$page); $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    $where="category=? AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')"; $args=[$category,$like,$like];
    $total=(int)query('SELECT COUNT(*) FROM public_posts WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10));$page=min($page,$pages);$offset=($page-1)*10;
    $rows=query('SELECT id,title,published_on FROM public_posts WHERE '.$where.' ORDER BY published_on DESC,id DESC LIMIT 10 OFFSET '.$offset,$args)->fetchAll();
    $pageUrl=static fn(int $number):string=>'/service.php?'.http_build_query(['topic'=>$topic,'q'=>$q,'page'=>$number]).'#support-list';
    ?>
<section class="guide-block support-board" id="support-list" aria-labelledby="support-board-heading"><h3 id="support-board-heading"><?=e($category)?> 공개자료</h3><p>게시물의 내용과 첨부자료를 확인할 수 있습니다.</p>
<div class="recruitment-tools"><p>총 <strong><?=$total?></strong>건</p><form class="search-form recruitment-search" method="get" action="/service.php" role="search"><input type="hidden" name="topic" value="<?=e($topic)?>"><label for="support-q" class="sr-only"><?=e($category)?> 검색</label><input id="support-q" type="search" name="q" maxlength="100" value="<?=e($q)?>" placeholder="제목 또는 내용 검색"><button class="button" type="submit">검색</button></form></div>
<div class="table-wrap guide-table"><table><caption class="sr-only"><?=e($category)?> 공개 게시물</caption><thead><tr><th scope="col">제목</th><th scope="col">게시일</th><th scope="col">첨부</th></tr></thead><tbody><?php foreach($rows as $row):$files=public_post_attachments($row);?><tr class="support-board-row"><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?php if($files):?><a href="<?=e($files[0]['path'])?>" download="<?=e($files[0]['label'])?>">다운로드<?=count($files)>1?' 외 '.(count($files)-1).'건':''?></a><?php else:?>—<?php endif;?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="3" class="empty">검색 결과가 없습니다. 다른 검색어로 확인해 주세요.</td></tr><?php endif;?></tbody></table></div>
<?php if($pages>1):?><nav class="recruitment-pagination" aria-label="<?=e($category)?> 페이지"><?php if($page>1):?><a href="<?=e($pageUrl($page-1))?>">이전</a><?php endif;?><span aria-current="page"><?=$page?> / <?=$pages?></span><?php if($page<$pages):?><a href="<?=e($pageUrl($page+1))?>">다음</a><?php endif;?></nav><?php endif;?>
<a class="button button-outline" href="/information.php?category=<?=rawurlencode($category)?>"><?=e($category)?> 전체 보기 →</a></section>
<?php }

function render_support_library(string $key): void {
    $documents=[
      'support-1-1'=>['support-access-guide','support-access-checklist'],
      'support-1-2'=>['support-access-guide','support-access-checklist'],
      'support-2-1'=>['support-fee-guide','support-facility-check-form'],
      'support-2-2'=>['support-fee-guide','support-facility-check-form'],
      'support-2-3'=>['support-lease-guide','support-facility-check-form'],
      'support-2-4'=>['support-movement-guide'],
      'support-2-5'=>['support-movement-guide'],
      'support-2-6'=>['support-movement-guide'],
      'support-3-1'=>['support-safety-guide'],
      'support-3-2'=>['support-safety-guide'],
      'support-3-3'=>['support-safety-metrics-guide'],
      'support-3-4'=>['support-safety-guide'],
      'support-3-5'=>['support-report-guide','support-report-form'],
      'support-3-6'=>['support-safety-guide'],
      'support-4-1'=>['support-technology-guide'],
      'support-5-1'=>['support-fire-guide'],
      'support-6-1'=>['support-billing-guide'],
      'support-6-2'=>['support-billing-guide'],
      'support-6-3'=>['support-rules-guide','support-rules-comment-form'],
      'support-6-4'=>['support-rules-guide','support-rules-comment-form'],
    ];
    if(isset($documents[$key])) { render_support_documents($documents[$key]); }
    if($key==='support-3-4') { render_support_board($key,'안전알리미'); }
    if($key==='support-6-3') { render_support_board($key,'사규'); }
}
