<?php
require_once dirname(__DIR__,2).'/app/bootstrap.php';
require_once APP_ROOT.'/app/open-data-provenance.php';
$slug=limited_text($_GET['dataset']??'',50);
$dataset=query('SELECT * FROM dataset_catalog WHERE slug=?',[$slug])->fetch();
header('Content-Type: application/json; charset=utf-8');
if(!$dataset) { http_response_code(404); echo '{"error":"dataset_not_found"}'; exit; }
if(($_GET['download']??'')==='1') {
 $filename=preg_match('/\A[a-z0-9][a-z0-9-]{0,49}\z/D',(string)$dataset['slug']) ? $dataset['slug'] : 'dataset';
 header('Content-Disposition: attachment; filename="haneul-'.$filename.'.json"');
 header('X-Content-Type-Options: nosniff');
}
$items=array_map(fn($row)=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR),query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position',[$dataset['id']])->fetchAll());
echo json_encode(['source'=>'HANEUL_SYNTHETIC_DATA','synthetic'=>true,'dataset'=>$dataset['slug'],'title'=>$dataset['title'],'updated_on'=>$dataset['updated_on'],'fields'=>open_dataset_ordered_fields($dataset),'items'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
