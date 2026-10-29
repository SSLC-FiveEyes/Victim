<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$contentTopics=['news-2-1'=>'publication','news-3-2'=>'photo','news-1-1'=>'press','participation-1-1'=>'notice','participation-2-2'=>'form'];
if(isset($contentTopics[(string)($_GET['topic']??'')])) { $contentKind=$contentTopics[(string)$_GET['topic']]; require __DIR__.'/content.php'; exit; }
if((string)($_GET['topic']??'')==='news-3-1') { require __DIR__.'/news-videos.php'; exit; }
require_once APP_ROOT.'/app/views/editorial.php';
require_once APP_ROOT.'/app/views/enriched.php';
$key=(string)($_GET['topic']??''); $topic=site_content()['topics'][$key]??null;
$recruitmentSearch=$_GET['q']??'';
if(in_array($key,['intro-4-5','disclosure-2-1','disclosure-2-2','management-1-1','management-2-1','management-2-4','support-3-4','support-6-3','news-4-1'],true) && is_string($recruitmentSearch)) { limited_text($recruitmentSearch,100); }
$dataWidget=[];
if(in_array($key,['disclosure-3-1','disclosure-3-2','disclosure-3-3','disclosure-5-1'],true)) {
    require_once APP_ROOT.'/app/views/disclosure-data.php';
    $dataWidget=prepare_disclosure_data($key);
}
$enrichment=site_enrichments()[$key]??null;
$feature=editorial_feature($key);
if($topic && isset($topic['feature_key'])) { $feature=editorial_feature($topic['feature_key']); }
if($feature) { $topic=$feature; }
if(!$topic) { abort_page(404,'안내를 찾을 수 없습니다','전체메뉴에서 필요한 안내를 선택해 주세요.'); }
$section=site_sections()[$topic['section']];
page_header($topic['title'],$topic['section']); sub_hero($topic['title'],$topic['group'].' · 하늘공항공사 안내',$section['label']);
if($feature) {
    echo '<main id="main" class="container content-section"><nav class="feature-shortcuts" aria-label="대표 서비스"><a class="button button-outline" href="/facilities.php?facility=F102">가족휴게실</a><a class="button button-outline" href="/service.php?topic=parking-guide">교통·주차</a><a class="button button-outline" href="/service.php?topic=airport-class">공항교실</a><a class="button button-outline" href="/service.php?topic=meeting-a">회의실 A</a><a class="button button-outline" href="/service.php?topic=esg-performance">ESG 활동</a></nav>';
    render_editorial($feature);
    if ($enrichment) { echo '<div class="guide-article guide-feature-additions">'; render_enriched_sections($enrichment); echo '</div>'; }
    if ($key==='esg-1-1') { require_once APP_ROOT.'/app/views/esg-library.php'; render_esg_library($key); }
    echo '</main>';
    page_footer(); exit;
}
if ($enrichment) { render_enriched_page($key,$topic,$section,$enrichment,$dataWidget); page_footer(); exit; }
?>
<main id="main" class="container content-section service-layout"><aside class="side-directory"><a class="side-heading" href="/section.php?id=<?=e($topic['section'])?>"><?=e($section['label'])?></a><?php foreach($section['groups'] as $group):?><details <?=$group['title']===$topic['group']?'open':''?>><summary><?=e($group['title'])?></summary><?php foreach($group['links'] as $link):?><a <?=$link['title']===$topic['title']?'aria-current="page" class="selected"':''?> href="<?=e($link['url'])?>"><?=e($link['title'])?></a><?php endforeach;?></details><?php endforeach;?></aside><article class="service-article"><span class="eyebrow">HANEUL PUBLIC SERVICE</span><h2><?=e($topic['title'])?></h2><p class="article-lead"><?=e($topic['intro'])?></p><section><h3>주요 안내</h3><?php foreach($topic['paragraphs'] as $paragraph):?><p><?=e($paragraph)?></p><?php endforeach;?></section><section><h3><?=e($topic['group']==='공공데이터개방'?'제공 항목과 이용 기준':'세부 내용')?></h3><div class="table-wrap"><table><tbody><?php foreach($topic['facts'] as [$label,$value]):?><tr><th scope="row"><?=e($label)?></th><td><?=e($value)?></td></tr><?php endforeach;?></tbody></table></div></section><?php if($topic['steps']):?><section><h3>이용·확인 순서</h3><ol class="journey-steps"><?php foreach($topic['steps'] as $i=>$step):?><li><span><?=sprintf('%02d',$i+1)?></span><div><strong><?=e($step['title'])?></strong><?php if($step['description']):?><p><?=e($step['description'])?></p><?php endif;?></div></li><?php endforeach;?></ol></section><?php endif;?><?php if($topic['group']==='갤러리'):?><div class="photo-gallery"><?php foreach(['airport-hero.png'=>'공항의 첫인상 · 하늘공항 전경','airport-interior.png'=>'햇살이 머무는 대합실','airport-parking.png'=>'보행 동선을 나눈 주차장','airport-culture.png'=>'여행 중 만나는 작은 공연','airport-coast.png'=>'공항 너머 지역의 풍경','airport-hotel.png'=>'머물기 좋은 여행의 하루'] as $image=>$caption):?><figure><img src="/assets/images/<?=e($image)?>" alt="<?=e($caption)?> · AI 생성 가상 이미지" loading="lazy"><figcaption><?=e($caption)?></figcaption></figure><?php endforeach;?></div><?php if($topic['title']==='동영상'):?><p class="muted">현재는 사진형 콘텐츠를 제공합니다. 동영상 파일은 등록되어 있지 않습니다.</p><?php endif;?><?php endif;?><section class="related-links"><h3>함께 보면 좋은 서비스</h3><?php foreach(contextual_links($topic) as [$title,$url]):?><a class="button button-outline" href="<?=e($url)?>"><?=e($title)?> →</a><?php endforeach;?><a class="button button-outline" href="/section.php?id=<?=e($topic['section'])?>">분야 전체 보기 →</a></section><p class="content-source">하늘공항공사 · 안내 기준일 2026.10.27</p></article></main><?php page_footer(); ?>
