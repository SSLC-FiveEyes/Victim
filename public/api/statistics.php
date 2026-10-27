<?php
require_once dirname(__DIR__,2).'/app/bootstrap.php';
require_once APP_ROOT.'/app/statistics.php';
$year=statistics_year();
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['source'=>'HANEUL_SYNTHETIC_DATA','synthetic'=>true,'year'=>$year,'items'=>synthetic_statistics($year)],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
