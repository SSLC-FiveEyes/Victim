<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/views/editorial.php';
$selected=(string)($_GET['facility']??'');
$airport=(string)($_GET['airport']??'전체');
if(!in_array($airport,['전체','하늘','가람','누리'],true)) { $airport='전체'; }
$dataset=query('SELECT id FROM dataset_catalog WHERE slug=?',['facilities'])->fetch();
$publicRows=$dataset?array_map(fn($r)=>json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR),query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position',[$dataset['id']])->fetchAll()):[];
$facility=null;
if($selected!=='') {
 foreach($publicRows as $row) { if(($row['facility_id']??'')===$selected) { $facility=$row; break; } }
 if(!$facility) { abort_page(404,'시설을 찾을 수 없습니다','공개 시설 목록에서 필요한 시설을 확인해 주세요.'); }
}
$guideDataset=query('SELECT id FROM dataset_catalog WHERE slug=?',['facility-guides'])->fetch();
$facilityGuide=null;
if($facility && $guideDataset) {
 foreach(query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position',[$guideDataset['id']])->fetchAll() as $item) {
  $detail=json_decode($item['payload'],true,512,JSON_THROW_ON_ERROR);
  if(($detail['facility_id']??null)===$selected && ($detail['name']??null)===$facility['name'] && ($detail['airport']??null)===$facility['airport']) { $facilityGuide=$detail; break; }
 }
}
$publicRows=array_values(array_filter($publicRows,fn($r)=>$airport==='전체'||$r['airport']===$airport));
$management=query('SELECT f.*,d.name department_name FROM facilities f JOIN departments d ON d.id=f.department_id ORDER BY f.id')->fetchAll();
page_header($facility?$facility['airport'].'공항 '.$facility['name']:'시설·사업','facilities');
sub_hero($facility?$facility['name'].' 이용안내':'시설·사업 안내','필요한 공간의 위치·이용시간·관련 안내를 확인하세요.','시설·사업');
?>
<main id="main" class="container content-section">
<nav class="feature-shortcuts" aria-label="시설 관련 서비스"><a class="button button-outline" href="/facilities.php#family-lounge">가족휴게실</a><a class="button button-outline" href="/service.php?topic=meeting-a">회의실 A</a><a class="button button-outline" href="/service.php?topic=airport-class">어린이 공항교실</a><a class="button button-outline" href="/service.php?topic=esg-performance">ESG 활동</a></nav>
<?php if(!$selected || $selected==='F102'): ?><section id="family-lounge" class="editorial-family"><?php render_editorial(editorial_feature('family-lounge')); ?></section>
<?php elseif($facility): ?>
<article class="editorial-body"><div class="editorial-kicker"><span><?=e($facility['category'])?></span><span><?=e($facility['airport'])?>공항</span></div>
<h2><?=e($facility['name'])?></h2><p class="article-lead"><?=e($facilityGuide['description']??'공항별 편의시설의 위치와 이용시간을 확인하세요.')?></p>
<dl class="editorial-facts"><div><dt>공항</dt><dd><?=e($facility['airport'])?>공항</dd></div><div><dt>위치</dt><dd><?=e($facility['terminal'].' '.$facility['floor'])?></dd></div><div><dt>운영시간</dt><dd><?=e($facility['hours'])?></dd></div><div><dt>시설번호</dt><dd><?=e($facility['facility_id'])?></dd></div></dl>
<?php if($facilityGuide): ?><section class="editorial-section"><h3>이용 전 확인</h3><p><?=e($facilityGuide['note'])?></p></section><?php endif; ?>
<section class="related-links"><h3>이어서 확인하세요</h3><?php if($facilityGuide && str_starts_with($facilityGuide['related_url'],'/') && !str_starts_with($facilityGuide['related_url'],'//')): ?><a class="button button-outline" href="<?=e($facilityGuide['related_url'])?>"><?=e($facilityGuide['related_label'])?> →</a><?php endif; ?><a class="button button-outline" href="/facilities.php?airport=<?=urlencode($facility['airport'])?>#public-facilities">같은 공항 시설 보기 →</a><a class="button button-outline" href="/data.php?dataset=facilities">공개 시설 자료 →</a></section></article>
<?php endif; ?>
<?php if(!$selected): ?><section><div class="section-heading"><h2>공항별 편의시설</h2><a class="inline-link" href="/data.php?dataset=facilities">공개 원자료 →</a></div><nav class="section-links" aria-label="공항 선택"><?php foreach(['전체','하늘','가람','누리'] as $name):?><a href="?airport=<?=urlencode($name)?>#public-facilities" <?=$name===$airport?'aria-current="page" class="selected"':''?>><?=e($name)?><?=$name==='전체'?'':'공항'?></a><?php endforeach;?></nav><div id="public-facilities" class="facility-public-grid"><?php foreach($publicRows as $f):?><article class="facility-public-card"><small><?=e($f['airport'])?>공항 · <?=e($f['category'])?></small><h3><?=e($f['name'])?></h3><p><?=e($f['terminal'].' '.$f['floor'])?><br><?=e($f['hours'])?></p><a class="inline-link" href="?facility=<?=urlencode($f['facility_id'])?>">시설 상세 보기 →</a></article><?php endforeach;?></div><p class="muted">표시된 시간은 정규 운영시간입니다. 임시 변경은 개별 공지와 시설 상세에서 확인하세요.</p></section>
<section class="editorial-section"><h2>공용시설 관리</h2><p>시설·업무 대장은 공개 편의시설 목록과 구분됩니다. 업체별 보고서와 내부 검토자료는 협력업무 포털의 배정 범위에서만 확인합니다.</p><div class="facility-grid"><?php foreach($management as $f):?><article class="facility-card"><div class="facility-body"><small><?=e($f['department_name'])?></small><h3><?=e($f['name'])?></h3><p>정기점검·예방정비와 검토 이력을 관리합니다.</p><a class="inline-link" href="/portal/jobs.php">업무 계정으로 확인 →</a></div></article><?php endforeach;?></div></section><?php endif; ?>
</main><?php page_footer(); ?>
