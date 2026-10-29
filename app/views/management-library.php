<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/post_attachments.php';

/** Public materials are read from the existing catalog, never the partner document store. */
function render_management_post_board(string $topic, string $category): void {
    $raw=$_GET['q']??'';
    $q=limited_text(is_string($raw)?$raw:'',100);
    $rawPage=$_GET['page']??'1'; $page=1;
    if(is_string($rawPage) && preg_match('/\A[0-9]+\z/D',$rawPage)) {
        $digits=ltrim($rawPage,'0'); $page=strlen($digits)>8 ? PHP_INT_MAX : (int)$digits;
    }
    $page=max(1,$page);
    $like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
    $where="category=? AND (title LIKE ? ESCAPE '!' OR body LIKE ? ESCAPE '!')";
    $args=[$category,$like,$like];
    $total=(int)query('SELECT COUNT(*) FROM public_posts WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10)); $page=min($page,$pages); $offset=($page-1)*10;
    $rows=query('SELECT id,title,published_on FROM public_posts WHERE '.$where.' ORDER BY published_on DESC,id DESC LIMIT 10 OFFSET '.$offset,$args)->fetchAll();
    $pageUrl=static fn(int $number): string => '/service.php?'.http_build_query(['topic'=>$topic,'q'=>$q,'page'=>$number]).'#management-list';
    $name=$category==='입찰'?'입찰 공고':'경영공시';
    ?>
<section class="guide-block management-board" id="management-list" aria-labelledby="management-board-heading">
<h3 id="management-board-heading"><?=e($name)?> 목록</h3>
<p><?php if($category==='입찰'):?>게시된 입찰 공고 전체를 보여줍니다. 게시물 상세에서 대상과 관련 자료를 확인할 수 있습니다.<?php else:?>게시물의 제목이나 내용으로 검색하고, 세부 내용과 첨부자료를 확인할 수 있습니다.<?php endif;?></p>
<div class="recruitment-tools"><p class="management-total">총 <strong><?=$total?></strong>건</p><form class="search-form recruitment-search" method="get" action="/service.php" role="search"><input type="hidden" name="topic" value="<?=e($topic)?>"><label for="management-q" class="sr-only"><?=e($name)?> 검색</label><input id="management-q" type="search" name="q" maxlength="100" value="<?=e($q)?>" placeholder="제목 또는 내용 검색"><button class="button" type="submit">검색</button></form></div>
<div class="table-wrap guide-table"><table><caption class="sr-only"><?=e($name)?> 제목, 게시일과 첨부자료</caption><thead><tr><th scope="col">제목</th><th scope="col">게시일</th><th scope="col">첨부</th></tr></thead><tbody>
<?php foreach($rows as $row): $files=public_post_attachments($row); ?><tr class="management-row"><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?php if($files):?><a href="<?=e($files[0]['path'])?>" download="<?=e($files[0]['label'])?>" aria-label="<?=e($row['title'])?> 첨부파일 다운로드">다운로드<?=count($files)>1?' 외 '.(count($files)-1).'건':''?></a><?php else:?>—<?php endif;?></td></tr><?php endforeach; ?>
<?php if(!$rows):?><tr><td colspan="3" class="empty">검색 결과가 없습니다. 다른 검색어로 확인해 주세요.</td></tr><?php endif;?></tbody></table></div>
<?php if($pages>1):?><nav class="recruitment-pagination" aria-label="<?=e($name)?> 페이지"><?php if($page>1):?><a href="<?=e($pageUrl($page-1))?>">이전</a><?php endif;?><span aria-current="page"><?=$page?> / <?=$pages?></span><?php if($page<$pages):?><a href="<?=e($pageUrl($page+1))?>">다음</a><?php endif;?></nav><?php endif;?>
<a class="button button-outline" href="/information.php?category=<?=rawurlencode($category)?>"><?=e($name)?> 전체 보기 →</a>
</section>
<?php }

function render_management_space_data(): void {
    $dataset=query('SELECT id,title,updated_on FROM dataset_catalog WHERE slug=?',['spaces'])->fetch();
    $rows=[];
    if($dataset) {
        foreach(query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position,id',[(int)$dataset['id']])->fetchAll() as $record) {
            $row=json_decode($record['payload'],true);
            if(is_array($row)) { $rows[]=$row; }
        }
    }
    ?>
<section class="guide-block management-spaces" aria-labelledby="management-spaces-heading"><h3 id="management-spaces-heading">공항별 공개 공간 자료</h3><p>공항별 공간의 용도·위치·면적을 소개합니다. 임대계약, 업체명과 임대료를 제공하는 목록은 아닙니다. 표시된 내용은 합성 자료입니다.</p>
<?php if($rows):?><div class="table-wrap guide-table"><table><caption class="sr-only">공항 공개 공간의 위치와 면적</caption><thead><tr><th scope="col">공항</th><th scope="col">층</th><th scope="col">용도</th><th scope="col">면적(㎡)</th></tr></thead><tbody><?php foreach($rows as $row):?><tr class="management-space-row"><td><?=e(is_scalar($row['airport']??null)?(string)$row['airport']:'—')?></td><td><?=e(is_scalar($row['floor']??null)?(string)$row['floor']:'—')?></td><td><?=e(is_scalar($row['purpose']??null)?(string)$row['purpose']:'—')?></td><td><?=e(is_scalar($row['area_m2']??null)?(string)$row['area_m2']:'—')?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p>공개 공간 자료가 없습니다.</p><?php endif;?>
<?php if($dataset):?><p>자료 갱신일 <?=e($dataset['updated_on'])?> · <?=count($rows)?>건</p><div class="data-widget-links"><a class="button button-outline" href="/data.php?dataset=spaces">항목 명세와 전체 자료 →</a><a class="button button-outline" href="/data.php?dataset=spaces&amp;format=csv">CSV 다운로드 →</a><a class="button button-outline" href="/api/data.php?dataset=spaces">JSON API →</a></div><?php endif;?></section>
<?php }

function render_management_form_library(): void {
    $rows=query("SELECT p.id,p.title,p.published_on,f.id AS file_id FROM public_content p LEFT JOIN public_content_files f ON f.content_id=p.id AND f.purpose='attachment' WHERE p.kind='form' AND p.is_published=1 ORDER BY CASE WHEN p.seed_key IN ('management-bid-review-form','management-contract-handover-form') THEN 0 ELSE 1 END,p.published_on DESC,p.id DESC LIMIT 10")->fetchAll(); ?>
<section class="guide-block management-forms" aria-labelledby="management-forms-heading"><h3 id="management-forms-heading">공개 서식</h3><p>등록된 공개 서식의 내용을 확인하고 첨부파일을 내려받을 수 있습니다. 해당 서식이 입찰 제출용이라는 뜻은 아닙니다.</p>
<?php if($rows):?><div class="table-wrap guide-table"><table><thead><tr><th scope="col">서식명</th><th scope="col">등록일</th><th scope="col">첨부</th></tr></thead><tbody><?php foreach($rows as $row):?><tr class="management-form-row"><td><a class="table-title" href="/content.php?kind=form&amp;id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?=$row['file_id']?'있음':'—'?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p>등록된 공개 서식이 없습니다.</p><?php endif;?>
<a class="button button-outline" href="/content.php?kind=form">서식자료실 전체 보기 →</a></section>
<?php }

function render_management_related_posts(string $category, array $titles, string $description): void {
    $rows=[];
    if($titles) {
        $markers=implode(',',array_fill(0,count($titles),'?'));
        $rows=query("SELECT id,title,published_on FROM public_posts WHERE category=? AND title IN ($markers) ORDER BY published_on DESC,id DESC",array_merge([$category],$titles))->fetchAll();
    }
    ?>
<section class="guide-block management-related" aria-labelledby="management-related-heading"><h3 id="management-related-heading">관련 공개자료</h3><p><?=e($description)?></p>
<?php if($rows):?><div class="table-wrap guide-table"><table><thead><tr><th scope="col">자료명</th><th scope="col">게시일</th><th scope="col">첨부</th></tr></thead><tbody><?php foreach($rows as $row):$files=public_post_attachments($row);?><tr class="management-related-row"><td><a class="table-title" href="/information.php?id=<?=(int)$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e($row['published_on'])?></td><td><?php if($files):?><a href="<?=e($files[0]['path'])?>" download="<?=e($files[0]['label'])?>">다운로드</a><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p>관련 게시물이 등록되면 이곳에서 확인할 수 있습니다.</p><?php endif;?>
<a class="button button-outline" href="/information.php?category=<?=rawurlencode($category)?>"><?=e($category)?> 자료 전체 보기 →</a></section>
<?php }

/** Read the current public record and its published attachment, if registered. */
function render_management_guide_document(string $title): void {
    $row=query("SELECT p.id,p.title,p.published_on,f.id AS file_id FROM public_content p LEFT JOIN public_content_files f ON f.content_id=p.id AND f.purpose='attachment' WHERE p.kind='form' AND p.is_published=1 AND p.title=? ORDER BY p.id DESC,f.id LIMIT 1",[$title])->fetch();
    if(!$row) { return; }
    ?>
<section class="guide-block management-document" aria-label="<?=e($row['title'])?>"><h3>자료 안내서</h3><div class="editorial-type-index"><strong><?=e($row['title'])?></strong><div><a href="/content.php?kind=form&amp;id=<?=(int)$row['id']?>">자료 상세 보기 →</a><?php if($row['file_id']):?> <a href="/content-file.php?id=<?=(int)$row['file_id']?>">PDF 다운로드 →</a><?php endif;?></div></div></section>
<?php }

/** A topic-specific bridge to actual published records and data. */
function render_management_library(string $key): void {
    $guideDocuments=[
        'management-3-1'=>'수의계약 공개항목 안내서',
        'management-3-2'=>'공항별 임대현황 확인 안내서',
        'management-3-3'=>'하도급계약 자료 확인 안내서',
        'management-4-1'=>'국외출장 공개자료 확인 안내서',
        'management-4-2'=>'국외출장 공개자료 확인 안내서',
    ];
    if(isset($guideDocuments[$key])) { render_management_guide_document($guideDocuments[$key]); }
    if($key==='management-1-1') { render_management_post_board($key,'경영공시'); return; }
    if(in_array($key,['management-2-1','management-2-4'],true)) { render_management_post_board($key,'입찰'); return; }
    if($key==='management-3-2') { render_management_space_data(); return; }
    if(in_array($key,['management-2-8','management-2-9'],true)) { render_management_form_library(); return; }
    $related=[
      'management-1-2'=>['경영공시',['2026 사업운영계획 자료','예산 편성 기본방향 자료'],'경영목표와 운영계획을 확인할 수 있는 공개 게시물입니다.'],
      'management-1-3'=>['경영공시',['경영공시 정정안내 자료','이해관계자 의견 반영 자료'],'공개 자료를 이해하는 데 참고할 게시물입니다.'],
      'management-2-2'=>['입찰',['여객 안내표지 정비 용역 공고','공용 라운지 조명 개선 공사 공고'],'공고별 안내와 자료를 통해 공개 절차를 살펴볼 수 있습니다.'],
      'management-2-3'=>['입찰',['교통광장 안내 키오스크 구매 공고','터미널 휴게의자 교체 구매 공고'],'물품 관련 공개 공고입니다. 별도의 구매규격 사전공개 기록은 제공하지 않습니다.'],
      'management-2-5'=>['입찰',[],'현재 별도로 등록된 개찰결과가 없습니다. 공고는 입찰 자료에서 확인할 수 있습니다.'],
      'management-2-6'=>['입찰',['상업공간 안내대 임대 공고'],'공개된 임대 관련 공고의 내용을 확인할 수 있습니다.'],
      'management-2-7'=>['입찰',['상업공간 안내대 임대 공고'],'상업공간 관련 공개 공고입니다. 이 사이트에서는 사업제안이나 입점 신청을 접수하지 않습니다.'],
      'management-3-1'=>['경영공시',['계약관리 현황 요약 자료'],'계약관리의 공개 요약입니다. 개별 수의계약 내역을 제공하는 자료는 아닙니다.'],
      'management-3-3'=>['경영공시',['계약관리 현황 요약 자료'],'계약관리의 공개 요약입니다. 개별 하도급계약 내역을 제공하는 자료는 아닙니다.'],
      'management-4-1'=>['경영공시',[],'등록된 해외출장보고 자료가 없습니다.'],
      'management-4-2'=>['경영공시',[],'등록된 임원 해외출장현황 자료가 없습니다.'],
    ];
    if(isset($related[$key])) { render_management_related_posts(...$related[$key]); }
}
