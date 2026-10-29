<?php
declare(strict_types=1);
/** Render a structured public guide while preserving its existing navigation. */
function render_enriched_sections(array $entry): void { ?>
<?php foreach($entry['sections'] ?? [] as $section): ?>
<section class="guide-block"><h3><?=e($section['title'])?></h3>
<?php foreach($section['paragraphs'] ?? [] as $paragraph): ?><p><?=e($paragraph)?></p><?php endforeach; ?>
<?php if(!empty($section['bullets'])): ?><ul class="guide-bullets"><?php foreach($section['bullets'] as $bullet): ?><li><?=e($bullet)?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if(!empty($section['table'])): $table=$section['table']; ?>
<?php if(($section['display']??'')==='timeline'): ?><ol class="guide-timeline"><?php foreach($table['rows'] as $row): ?><li><span><?=e($row[0])?></span><div><strong><?=e($row[1])?></strong><p><?=e($row[2]??'')?></p></div></li><?php endforeach; ?></ol>
<?php elseif(($section['display']??'')==='cards'): ?><ul class="guide-role-cards"><?php foreach($table['rows'] as $row): ?><li><strong><?=e($row[0])?></strong><p><?=e($row[1]??'')?></p></li><?php endforeach; ?></ul>
<?php else: ?><div class="table-wrap guide-table"><table><caption class="sr-only"><?=e($section['title'])?></caption><thead><tr><?php foreach($table['headings'] as $heading): ?><th scope="col"><?=e($heading)?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($table['rows'] as $row): ?><tr><?php foreach($row as $cell): ?><td><?=e($cell)?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endif; ?>
<?php foreach($section['faq'] ?? [] as [$question,$answer]): ?><details class="guide-faq"><summary><?=e($question)?></summary><p><?=e($answer)?></p></details><?php endforeach; ?>
</section><?php endforeach; ?>
<?php }
function render_enriched_page(string $key, array $topic, array $section, array $entry, array $dataWidget=[]): void {
    $heroImages=[
        'intro-1-1'=>['haneul-headquarters-v1.png','하늘공항공사의 본사 건물과 주변 거리'],
        'intro-1-2'=>['haneul-leadership-v1.png','공항 운영을 논의하는 경영진과 직원'],
        'intro-1-6'=>['haneul-access-v1.png','공항 건물로 이어지는 보행 동선'],
        'intro-3-2'=>['haneul-vision2035-v1.png','공항과 지역의 풍경'],
        'intro-4-1'=>['haneul-careers-v1.png','공항 현장에서 함께 일하는 직원들'],
        'intro-4-3'=>['haneul-training-v1.png','공항 운영을 함께 배우는 직원들'],
    ];
    ?>
<main id="main" class="container content-section service-layout guide-layout">
<aside class="side-directory"><a class="side-heading" href="/section.php?id=<?=e($topic['section'])?>"><?=e($section['label'])?></a><?php foreach($section['groups'] as $group): ?><details <?=$group['title']===$topic['group']?'open':''?>><summary><?=e($group['title'])?></summary><?php foreach($group['links'] as $link): ?><a <?=$link['title']===$topic['title']?'aria-current="page" class="selected"':''?> href="<?=e($link['url'])?>"><?=e($link['title'])?></a><?php endforeach; ?></details><?php endforeach; ?></aside>
<article class="guide-article"><div class="guide-heading"><span class="guide-eyebrow"><?=e($topic['group'])?></span><h2><?=e($topic['title'])?></h2><p><?=e($entry['lead'])?></p></div>
<?php if($key==='intro-1-5' && is_file(APP_ROOT.'/public/assets/images/haneul-haru-v1.png')): ?><div class="guide-brand"><div class="guide-brand-logo"><span class="guide-brand-symbol"><?=icon('plane',64)?></span><span><strong>하늘공항공사</strong><small>HANEUL AIRPORT CORPORATION</small></span></div><div><img src="/assets/images/haneul-haru-v1.png" alt="구름 모양 공항 안내 캐릭터 하루"></div></div><?php endif; ?>
<?php if(isset($heroImages[$key]) && is_file(APP_ROOT.'/public/assets/images/'.$heroImages[$key][0])): ?><figure class="guide-hero"><img src="/assets/images/<?=e($heroImages[$key][0])?>" alt="<?=e($heroImages[$key][1])?>" loading="lazy"></figure><?php endif; ?>
<?php if(!empty($entry['highlights'])): ?><dl class="guide-highlights"><?php foreach($entry['highlights'] as $highlight): ?><div><dt><?=e($highlight['label'])?></dt><dd><?=e($highlight['value'])?></dd></div><?php endforeach; ?></dl><?php endif; ?>
<?php if($key==='intro-4-5'): require_once __DIR__.'/recruitment.php'; render_recruitment_notices(); endif; ?>
<?php if(in_array($key,['disclosure-2-1','disclosure-2-2'],true)): require_once __DIR__.'/disclosure-board.php'; render_disclosure_board($key); endif; ?>
<?php if($dataWidget && function_exists('render_disclosure_data')): render_disclosure_data($key,$dataWidget); endif; ?>
<?php if($key==='esg-5-1'): require_once __DIR__.'/esg-data.php'; render_esg_data(); endif; ?>
<?php render_enriched_sections($entry); ?>
<?php if(str_starts_with($key,'management-')): require_once __DIR__.'/management-library.php'; render_management_library($key); endif; ?>
<?php if(str_starts_with($key,'support-')): require_once __DIR__.'/support-library.php'; render_support_library($key); endif; ?>
<?php if(str_starts_with($key,'participation-')): require_once __DIR__.'/participation-library.php'; render_participation_library($key); endif; ?>
<?php if(str_starts_with($key,'guide-')): require_once __DIR__.'/usage-library.php'; render_usage_library($key); endif; ?>
<?php if($key==='news-4-1'): require_once __DIR__.'/support-library.php'; render_support_board($key,'안전알리미'); endif; ?>
<?php if(str_starts_with($key,'esg-')): require_once __DIR__.'/esg-library.php'; render_esg_library($key); endif; ?>
<?php if(!empty($entry['attachments'])): ?><section class="guide-block"><h3>첨부자료</h3><ul class="editorial-downloads"><?php foreach($entry['attachments'] as $attachment): ?><li><a href="<?=e($attachment['url'])?>" download><?=icon('download',20)?> <?=e($attachment['label'])?><small><?=e($attachment['format'])?></small></a></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php $links=$entry['links']??[]; if($links): ?><section class="guide-related"><h3>관련 서비스</h3><div><?php foreach($links as $link): ?><a href="<?=e($link['url'])?>"><?=e($link['label'])?> <span aria-hidden="true">↗</span></a><?php endforeach; ?></div></section><?php endif; ?>
<p class="guide-source">하늘공항공사 · <?=e($topic['group'])?></p></article></main>
<?php }
