<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$id=(string)($_GET['id']??'intro'); $section=site_sections()[$id]??null;
if(!$section) { abort_page(404,'메뉴를 찾을 수 없습니다','전체메뉴에서 다시 선택해 주세요.'); }
$groupName=limited_text($_GET['group']??'',80); $groups=$section['groups'];
if ($groupName!=='') {
    $groups=array_values(array_filter($groups,static fn($group)=>$group['title']===$groupName));
    if (!$groups) { abort_page(404,'메뉴를 찾을 수 없습니다','분야 전체보기에서 다시 선택해 주세요.'); }
}
$descriptions=[
 'intro'=>'공사의 역할과 조직, 경영 방향과 채용 정보를 만나보세요.',
 'disclosure'=>'정보공개 제도와 공공데이터, 사업별 공개자료를 확인하세요.',
 'esg'=>'환경과 사회, 책임 있는 운영을 위한 약속과 활동을 소개합니다.',
 'management'=>'경영공시와 계약·입찰 등 열린 경영 정보를 확인하세요.',
 'support'=>'공항 운영과 협력업무에 필요한 안내와 자료를 제공합니다.',
 'news'=>'하늘공항의 새로운 소식과 간행물, 현장 사진을 만나보세요.',
 'participation'=>'공지와 서식, 고객의 의견을 전할 수 있는 서비스를 안내합니다.',
 'guide'=>'개인정보와 고객서비스 등 누리집 이용에 필요한 기준을 안내합니다.',
];
$groupDescriptions=[
 'intro|HAC 경영전략'=>'안전한 공항과 지역의 내일을 위한 설립 목적, 사업 방향과 비전을 소개합니다.',
 'intro|인재채용'=>'공항의 내일을 함께 만들어 갈 인재상과 직무, 채용 정보를 확인하세요.',
 'disclosure|정보공개제도'=>'정보를 찾는 방법과 공개 절차, 문의 경로를 안내합니다.',
 'disclosure|사전정보 공개'=>'공사가 공개한 자료를 목록에서 살펴보고 내용을 확인하세요.',
 'disclosure|공공데이터개방'=>'데이터 항목과 제공 형식을 살펴보고 파일과 API를 이용하세요.',
 'disclosure|사업실명제'=>'연도별 사업의 목적과 추진 현황, 공개 자료를 확인하세요.',
 'disclosure|항공통계'=>'공항별 이용 지표와 데이터 조회 방법을 안내합니다.',
];
$count=array_sum(array_map(fn($group)=>count($group['links']),$groups));
$displayTitle=$groupName!==''?$groupName:$section['label'];
$description=$groupName!==''?($groupDescriptions[$id.'|'.$groupName]??$groupName.'의 주요 안내와 관련 정보를 확인하세요.'):($descriptions[$id]??'필요한 정보를 분야별로 찾아보세요.');
page_header($displayTitle,$id); sub_hero($displayTitle,$description,$section['label']);
?>
<main id="main" class="container content-section"><div class="directory-intro"><div><span class="guide-eyebrow">HANEUL AIRPORT CORPORATION</span><h2><?=e($displayTitle)?> 한눈에 보기</h2><p><?=e($description)?></p><?php if($groupName!==''):?><a class="inline-link" href="/section.php?id=<?=e($id)?>"><?=e($section['label'])?> 전체 보기 →</a><?php endif;?></div><span class="directory-count"><strong><?=$count?></strong>개의 안내</span></div>
<?php if($groupName!==''): ?><div class="group-item-grid"><?php foreach($groups[0]['links'] as $i=>$link):
    $params=[]; parse_str((string)parse_url($link['url'],PHP_URL_QUERY),$params);
    $topic=(string)($params['topic']??''); $intro=site_enrichments()[$topic]['lead']??(site_content()['topics'][$topic]['intro']??'');
?><a class="group-item" href="<?=e($link['url'])?>"><span class="group-item-number"><?=sprintf('%02d',$i+1)?></span><h3><?=e($link['title'])?></h3><?php if($intro!==''):?><p><?=e($intro)?></p><?php endif;?><span class="group-item-more">자세히 보기 →</span></a><?php endforeach; ?></div>
<?php else: ?><div class="directory-grid"><?php foreach($groups as $group):?><section class="directory-card"><h3><?=e($group['title'])?></h3><ul><?php foreach($group['links'] as $link):?><li><a href="<?=e($link['url'])?>"><?=e($link['title'])?> <span aria-hidden="true">→</span></a></li><?php endforeach;?></ul></section><?php endforeach;?></div><?php endif; ?></main><?php page_footer(); ?>
