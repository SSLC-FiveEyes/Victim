<?php
require_once APP_ROOT.'/app/open-data-provenance.php';
$slug=limited_text($_GET['dataset']??'',50); $dataset=null; $rows=[];
if($slug!=='') {
 $dataset=query('SELECT * FROM dataset_catalog WHERE slug=?',[$slug])->fetch();
 if(!$dataset) { abort_page(404,'데이터를 찾을 수 없습니다','데이터 목록에서 다시 선택해 주세요.'); }
 $fields=open_dataset_ordered_fields($dataset);
 $rows=array_map(fn($r)=>json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR),query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position',[$dataset['id']])->fetchAll());
 if(($_GET['format']??'')==='csv') {
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="haneul-synthetic-'.$slug.'.csv"');
  $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,array_keys($fields),',','"',''); foreach($rows as $row) { $values=[]; foreach($fields as $key=>$label) { $values[]=$row[$key]??''; } fputcsv($out,$values,',','"',''); } fclose($out); return;
 }
}
page_header('공공데이터','disclosure'); sub_hero('공공데이터','목록별 제공 항목과 갱신일을 확인하고 필요한 형식으로 이용하세요.','정보공개');
?>
<main id="main" class="container content-section"><?php if($dataset):?>
<h2><?=e($dataset['title'])?></h2><p class="article-lead"><?=e($dataset['description'])?></p><div class="table-wrap"><table><tbody><tr><th>담당 부서</th><td><?=e($dataset['department'])?></td><th>갱신 주기</th><td><?=e($dataset['frequency'])?></td></tr><tr><th>최종 갱신일</th><td><?=e($dataset['updated_on'])?></td><th>레코드 수</th><td><?=count($rows)?>행</td></tr></tbody></table></div><section class="dataset-section"><h3>항목 명세</h3><div class="table-wrap"><table><thead><tr><th>필드명</th><th>설명</th></tr></thead><tbody><?php foreach($fields as $key=>$label):?><tr><td><?=e($key)?></td><td><?=e($label)?></td></tr><?php endforeach;?></tbody></table></div></section><div class="list-tools"><h3>데이터 미리보기</h3><div><a class="button button-outline" href="?dataset=<?=urlencode($slug)?>&amp;format=csv">CSV 다운로드</a> <a class="button button-outline" href="/api/data.php?dataset=<?=urlencode($slug)?>">JSON API</a> <a class="button button-outline" href="/api/data.php?dataset=<?=urlencode($slug)?>&amp;download=1">JSON 다운로드</a></div></div><div class="table-wrap dataset-table"><table><thead><tr><?php foreach($fields as $label):?><th><?=e($label)?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $row):?><tr><?php foreach($fields as $key=>$label):?><td><?=e($row[$key]??'')?></td><?php endforeach;?></tr><?php endforeach;?></tbody></table></div><a class="button button-outline" href="/data.php">데이터 목록</a>
<?php else:$datasets=query('SELECT d.*,COUNT(r.id) records FROM dataset_catalog d LEFT JOIN dataset_records r ON r.dataset_id=d.id GROUP BY d.id ORDER BY d.id')->fetchAll();?>
<div class="list-tools"><h2>공개 데이터 목록</h2><a class="button button-outline" href="?year=2026">월간 여객·운항 통계</a></div><div class="table-wrap"><table><thead><tr><th>데이터명</th><th>담당 부서</th><th>주기</th><th>레코드</th><th>갱신일</th></tr></thead><tbody><?php foreach($datasets as $d):?><tr><td><a class="table-title" href="?dataset=<?=urlencode($d['slug'])?>"><?=e($d['title'])?></a><small class="table-sub"><?=e($d['description'])?></small></td><td><?=e($d['department'])?></td><td><?=e($d['frequency'])?></td><td><?=$d['records']?>행</td><td class="nowrap"><?=e($d['updated_on'])?></td></tr><?php endforeach;?></tbody></table></div><section class="dataset-section"><h3>제공 형식과 자료 해석</h3><p>상세 화면에서 필드 명세·원자료·CSV·JSON API를 확인할 수 있습니다. 월간 여객·운항 통계는 연도별로 별도 조회합니다. 모든 데이터는 가상 기관을 위한 합성 자료이며 실제 통계·실시간 현황을 의미하지 않습니다.</p></section><?php endif;?></main><?php page_footer(); ?>
