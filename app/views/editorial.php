<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/public-info.php';

function editorial_image(string $id): string {
    if (function_exists('site_media_image')) { return site_media_image($id, 'editorial-photo'); }
    return '';
}

function render_family_location(): void { ?>
<section class="editorial-section"><h3>2층에서 찾아오시는 길</h3><div class="location-plan" role="img" aria-label="가상 여객터미널 2층 개념도. 엘리베이터에서 공용 통로를 따라 가족휴게실 F102와 수유실 F103으로 이동합니다."><div class="location-node">엘리베이터<span>1층 안내데스크 연결</span></div><div class="location-corridor">2층 공용 통로 <span aria-hidden="true">→</span></div><div class="location-destinations"><strong>가족휴게실 F102</strong><span>수유실 F103 · 별도 공간</span></div></div><p class="muted">배치 관계를 설명하는 가상 개념도입니다. 실제 공항 지도·거리·보안구역을 나타내지 않습니다.</p></section>
<?php }

function render_esg_activities(): void {
    $dataset = query('SELECT id,updated_on FROM dataset_catalog WHERE slug=?', ['esg'])->fetch();
    $records = $dataset ? query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position', [$dataset['id']])->fetchAll() : [];
    $rows = array_map(fn($r) => json_decode($r['payload'], true, 512, JSON_THROW_ON_ERROR), $records);
    $rows = array_values(array_filter($rows, fn($r) => (int)$r['quarter'] >= 1 && (int)$r['quarter'] <= 3));
    $totals = [];
    foreach ($rows as $row) {
        $key = $row['activity'].'|'.$row['unit'];
        $totals[$key] ??= ['activity'=>$row['activity'], 'unit'=>$row['unit'], 'value'=>0];
        $totals[$key]['value'] += (int)$row['count'];
    }
    $max = $totals ? max(array_column($totals, 'value')) : 1;
    ?>
    <section class="editorial-section"><h3>1~3분기 활동 기록</h3><p>3개 공항의 같은 활동·같은 단위만 묶었습니다. 자료 갱신일 <?=e($dataset['updated_on'] ?? '확인 중')?> · 모든 값은 합성 자료입니다.</p>
    <?php if (!$rows): ?><p class="info-box">공개 원자료가 준비되면 활동 지표를 표시합니다.</p><?php else: ?>
    <div class="esg-metrics"><?php foreach ($totals as $metric): ?><article><span><?=e($metric['activity'])?></span><strong><?=number_format($metric['value'])?><small><?=e($metric['unit'])?></small></strong><meter min="0" max="<?=max(1,$max)?>" value="<?=$metric['value']?>"><?=e($metric['value'].' '.$metric['unit'])?></meter></article><?php endforeach; ?></div>
    <details class="editorial-disclosure"><summary>분기별 원자료 <?=count($rows)?>건 보기</summary><div class="table-wrap"><table><caption class="sr-only">2026년 1~3분기 합성 ESG 활동 원자료</caption><thead><tr><th scope="col">분기</th><th scope="col">공항</th><th scope="col">활동</th><th scope="col">기록</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?=$r['quarter']?>분기</td><td><?=e($r['airport'])?></td><td><?=e($r['activity'])?></td><td><?=e($r['count'].' '.$r['unit'])?></td></tr><?php endforeach; ?></tbody></table></div></details>
    <?php endif; ?></section>
<?php }

function render_editorial(array $feature): void {
    ?>
    <div class="editorial-body editorial-<?=e($feature['type'])?>">
    <div class="editorial-kicker"><span><?=e($feature['group'])?></span><span>가상 기관 서비스</span></div>
    <h2><?=e($feature['title'])?></h2><p class="article-lead"><?=e($feature['intro'])?></p>
    <?php if (!empty($feature['hero_asset_id']) && ($picture = editorial_image($feature['hero_asset_id']))): ?><figure class="editorial-hero"><?=$picture?><figcaption>이용 공간을 설명하기 위해 생성한 가상 이미지입니다.</figcaption></figure><?php endif; ?>
    <dl class="editorial-facts"><?php foreach ($feature['facts'] as [$label,$value]): ?><div><dt><?=e($label)?></dt><dd><?=e($value)?></dd></div><?php endforeach; ?></dl>
    <?php if ($feature['type'] === 'facility'): render_family_location(); endif; ?>
    <?php if ($feature['type'] === 'esg'): render_esg_activities(); endif; ?>
    <?php foreach ($feature['sections'] as $section): ?><section class="editorial-section"><h3><?=e($section['title'])?></h3>
    <?php foreach ($section['paragraphs'] ?? [] as $paragraph): ?><p><?=e($paragraph)?></p><?php endforeach; ?>
    <?php if (isset($section['bullets'])): ?><ul class="editorial-list"><?php foreach ($section['bullets'] as $bullet): ?><li><?=e($bullet)?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php if (isset($section['table'])): $table=$section['table']; ?><div class="table-wrap"><table><caption class="sr-only"><?=e($section['title'])?></caption><thead><tr><?php foreach ($table['headings'] as $heading): ?><th scope="col"><?=e($heading)?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($table['rows'] as $row): ?><tr><?php foreach ($row as $cell): ?><td><?=e($cell)?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <?php if (isset($section['timeline'])): ?><ol class="editorial-timeline"><?php foreach ($section['timeline'] as [$date,$title,$body]): ?><li><span><?=e($date)?></span><div><strong><?=e($title)?></strong><p><?=e($body)?></p></div></li><?php endforeach; ?></ol><?php endif; ?>
    <?php foreach ($section['faq'] ?? [] as [$question,$answer]): ?><details class="editorial-disclosure"><summary><?=e($question)?></summary><p><?=e($answer)?></p></details><?php endforeach; ?>
    </section><?php endforeach; ?>
    <?php if (!empty($feature['attachments'])): ?><section class="editorial-section"><h3>공개 첨부자료</h3><ul class="editorial-downloads"><?php foreach ($feature['attachments'] as [$title,$url,$format]): ?><li><a href="<?=e($url)?>" download><?=icon('download',20)?> <?=e($title)?><small><?=e($format)?></small></a></li><?php endforeach; ?></ul><p class="muted">내부 보고서와 업체별 검토자료는 포함하지 않은 자체 작성 합성 자료입니다.</p></section><?php endif; ?>
    <section class="related-links"><h3>이어서 확인하세요</h3><?php foreach ($feature['links'] as [$label,$url]): ?><a class="button button-outline" href="<?=e($url)?>"><?=e($label)?> →</a><?php endforeach; ?></section>
    <p class="content-source">내용 책임 <?=e($feature['department'])?> · 최종 검토 <?=e($feature['updated_on'])?> · 가상 일정·합성 자료</p>
    </div>
<?php }
