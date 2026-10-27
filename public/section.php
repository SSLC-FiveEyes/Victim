<?php
require_once dirname(__DIR__).'/app/views/layout.php';
$id=(string)($_GET['id']??'intro'); $section=site_sections()[$id]??null;
if(!$section) { abort_page(404,'메뉴를 찾을 수 없습니다','전체메뉴에서 다시 선택해 주세요.'); }
page_header($section['label'],$id); sub_hero($section['label'],'필요한 정보를 분야별로 찾아보세요.',$section['label']);
?>
<main id="main" class="container content-section"><div class="section-intro"><span class="eyebrow">HANEUL INFORMATION</span><h2><?=e($section['label'])?> 한눈에 보기</h2><p>공항을 이용하는 여러분과 기업·지역사회에 필요한 정보를 연결합니다.</p></div><div class="directory-grid"><?php foreach($section['groups'] as $group):?><section class="directory-card"><h3><?=e($group['title'])?></h3><ul><?php foreach($group['links'] as $link):?><li><a href="<?=e($link['url'])?>"><?=e($link['title'])?> <span>→</span></a></li><?php endforeach;?></ul></section><?php endforeach;?></div></main><?php page_footer(); ?>
