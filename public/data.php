<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/statistics.php';
if(!isset($_GET['year']) && !isset($_GET['format']) || isset($_GET['dataset'])) { require APP_ROOT.'/app/views/data-catalog.php'; exit; }
$year=statistics_year(); $rows=synthetic_statistics($year);
if(($_GET['format']??'')==='csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="haneul-synthetic-'.$year.'.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,array_keys($rows[0]),',','"',''); foreach($rows as $row) { fputcsv($out,$row,',','"',''); } fclose($out); exit;
}
page_header('공공데이터·항공통계','disclosure'); sub_hero('공공데이터·항공통계','가상 통계로 살펴보는 지역공항의 일상','정보공개');
?>
<main id="main" class="container content-section"><div class="info-box"><h2>월별 공항 이용 현황</h2><p>3개 가상 공항의 월별 여객·운항 횟수입니다. 모든 수치는 결정식으로 생성한 교육용 데이터이며 실제 이용실적이 아닙니다.</p></div><div class="list-tools"><form class="search-form"><label for="year">기준연도</label><select name="year" id="year"><?php for($y=2026;$y>=2016;$y--):?><option <?=$y===$year?'selected':''?>><?=$y?></option><?php endfor;?></select><button class="button">조회</button></form><a class="button button-outline" href="?year=<?=$year?>&amp;format=csv">CSV 다운로드</a><a class="button button-outline" href="/api/statistics.php?year=<?=$year?>">JSON API</a></div><div class="table-wrap"><table><thead><tr><th>공항</th><th>연월</th><th>여객 (가상)</th><th>운항 (가상)</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=e($row['airport'])?>공항</td><td><?=$row['year']?>.<?=sprintf('%02d',$row['month'])?></td><td><?=number_format($row['passengers'])?></td><td><?=number_format($row['flights'])?></td></tr><?php endforeach;?></tbody></table></div></main><?php page_footer(); ?>
