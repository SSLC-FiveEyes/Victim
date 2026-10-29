<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/statistics.php';

/** Read-only data for the disclosure widgets. Call before page output. */
function prepare_disclosure_data(string $key): array {
    if (in_array($key,['disclosure-3-1','disclosure-3-2','disclosure-3-3'],true)) {
        $datasets=query('SELECT d.slug,d.title,d.department,d.frequency,d.updated_on,COUNT(r.id) AS records FROM dataset_catalog d LEFT JOIN dataset_records r ON r.dataset_id=d.id GROUP BY d.id ORDER BY d.id')->fetchAll();
        return ['datasets'=>$datasets];
    }
    if ($key==='disclosure-5-1') {
        $year=statistics_year();
        $rows=synthetic_statistics($year); $totals=[];
        foreach($rows as $row) {
            $airport=(string)$row['airport'];
            $totals[$airport]??=['airport'=>$airport,'passengers'=>0,'flights'=>0];
            $totals[$airport]['passengers']+=(int)$row['passengers'];
            $totals[$airport]['flights']+=(int)$row['flights'];
        }
        return ['year'=>$year,'rows'=>$rows,'totals'=>array_values($totals)];
    }
    return [];
}

function render_disclosure_data(string $key,array $data): void {
    if(in_array($key,['disclosure-3-1','disclosure-3-3'],true)) {
        $datasets=$data['datasets']??[]; ?>
<section class="guide-block data-widget" aria-labelledby="data-widget-title"><h3 id="data-widget-title">공개 데이터 목록</h3><p>자료명을 선택하면 항목 명세와 원자료를 확인할 수 있습니다.</p>
<div class="table-wrap guide-table data-widget-table"><table><caption class="sr-only">자료명, 담당 부서, 행 수와 이용 경로</caption><thead><tr><th scope="col">자료명</th><th scope="col">담당 부서</th><th scope="col">행 수</th><th scope="col">이용하기</th></tr></thead><tbody><?php foreach($datasets as $dataset): $slug=rawurlencode((string)$dataset['slug']); ?>
<tr><td><a class="table-title" href="/data.php?dataset=<?=e($slug)?>"><?=e($dataset['title'])?></a></td><td><?=e($dataset['department'])?></td><td><?=number_format((int)$dataset['records'])?>행</td><td class="data-widget-actions"><a href="/data.php?dataset=<?=e($slug)?>&amp;format=csv" aria-label="<?=e($dataset['title'])?> CSV 다운로드">CSV</a> <a href="/api/data.php?dataset=<?=e($slug)?>" aria-label="<?=e($dataset['title'])?> JSON 보기">JSON</a></td></tr>
<?php endforeach; ?><?php if(!$datasets):?><tr><td colspan="4" class="empty">등록된 데이터가 없습니다.</td></tr><?php endif;?></tbody></table></div></section>
<?php return; }
    if($key==='disclosure-3-2') {
        $dataset=$data['datasets'][0]??null; ?>
<section class="guide-block data-widget" aria-labelledby="data-api-title"><h3 id="data-api-title">API 조회 예시</h3><?php if($dataset):
    $slug=rawurlencode((string)$dataset['slug']); $api='/api/data.php?dataset='.$slug; $csv='/data.php?dataset='.$slug.'&format=csv'; ?>
<p><strong><?=e($dataset['title'])?></strong> 자료를 아래 경로로 확인할 수 있습니다. JSON 응답에는 자료명, 항목 설명과 데이터 행이 포함됩니다.</p><div class="data-api-example"><span>GET</span><code><?=e($api)?></code></div><p class="data-api-meta"><?=number_format((int)$dataset['records'])?>행 · 갱신일 <?=e($dataset['updated_on'])?></p><div class="data-widget-links"><a class="button button-outline" href="<?=e($api)?>">JSON 응답 보기 →</a><a class="button button-outline" href="<?=e($csv)?>">같은 데이터 CSV 받기 →</a><a class="button button-outline" href="/data.php?dataset=<?=e($slug)?>">항목 명세 보기 →</a></div>
<?php else:?><p>등록된 데이터가 없습니다. 자료가 등록되면 조회 예시가 표시됩니다.</p><?php endif;?></section>
<?php return; }
    if($key==='disclosure-5-1') {
        $year=(int)$data['year']; $totals=$data['totals']; $max=1;
        foreach($totals as $total) { $max=max($max,(int)$total['passengers']); } ?>
<section class="guide-block data-widget statistics-widget" aria-labelledby="annual-statistics-title"><h3 id="annual-statistics-title">공항별 연간 합계</h3><p>선택한 연도의 월별 합계입니다. 아래 수치는 합성 데이터이며 실제 공항 이용 실적이 아닙니다.</p>
<form action="/service.php" method="get" class="statistics-select"><input type="hidden" name="topic" value="disclosure-5-1"><label for="statistics-year">기준연도</label><select id="statistics-year" name="year"><?php for($y=2026;$y>=2016;$y--):?><option value="<?=$y?>" <?=$y===$year?'selected':''?>><?=$y?>년</option><?php endfor;?></select><button class="button" type="submit">조회</button></form>
<div class="annual-totals"><?php foreach($totals as $total): $passengers=(int)$total['passengers']; $flights=(int)$total['flights']; ?><article class="annual-total" data-airport="<?=e($total['airport'])?>" data-passengers="<?=$passengers?>" data-flights="<?=$flights?>"><h4><?=e($total['airport'])?>공항</h4><div><span>연간 여객</span><strong><?=number_format($passengers)?><small>명</small></strong></div><meter min="0" max="<?=$max?>" value="<?=$passengers?>" aria-label="<?=e($total['airport'])?>공항 연간 여객"><?=number_format($passengers)?>명</meter><p>연간 운항 <strong><?=number_format($flights)?></strong>회</p></article><?php endforeach; ?></div>
<div class="data-widget-links"><a class="button button-outline" href="/data.php?year=<?=$year?>">월별 상세 보기 →</a><a class="button button-outline" href="/data.php?year=<?=$year?>&amp;format=csv">CSV 다운로드 →</a><a class="button button-outline" href="/api/statistics.php?year=<?=$year?>">JSON API →</a></div></section>
<?php }
}
