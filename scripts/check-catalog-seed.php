<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/app/config/database.php';
$catalog=json_decode(file_get_contents(dirname(__DIR__).'/database/content.json'),true,512,JSON_THROW_ON_ERROR);
$report=['mode'=>'read-only','would_insert'=>[],'duplicate_matches'=>[]];
foreach (['posts'=>['public_posts','title'],'offers'=>['service_offers','title'],'datasets'=>['dataset_catalog','slug']] as $source=>[$table,$key]) {
    $missing=[]; $duplicates=[];
    $statement=db()->prepare('SELECT COUNT(*) FROM '.$table.' WHERE '.$key.'=?');
    foreach ($catalog[$source] as $row) {
        $statement->execute([$row[$key]]); $count=(int)$statement->fetchColumn();
        if($count===0) { $missing[]=$row[$key]; }
        if($count>1) { $duplicates[]=$row[$key]; }
    }
    $report['would_insert'][$table]=count($missing);
    $report['duplicate_matches'][$table]=$duplicates;
    if($missing) { $report['missing'][$table]=$missing; }
}
$report['status']=array_sum($report['would_insert'])===0 && !array_filter($report['duplicate_matches'])?'aligned':'review_required';
echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
exit($report['status']==='aligned'?0:1);
