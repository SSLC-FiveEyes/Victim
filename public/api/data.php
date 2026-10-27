<?php
require_once dirname(__DIR__,2).'/app/bootstrap.php';
$slug=limited_text($_GET['dataset']??'',50);
$dataset=query('SELECT * FROM dataset_catalog WHERE slug=?',[$slug])->fetch();
header('Content-Type: application/json; charset=utf-8');
if(!$dataset) { http_response_code(404); echo '{"error":"dataset_not_found"}'; exit; }
$items=array_map(fn($row)=>json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR),query('SELECT payload FROM dataset_records WHERE dataset_id=? ORDER BY position',[$dataset['id']])->fetchAll());
echo json_encode(['source'=>'HANEUL_SYNTHETIC_DATA','synthetic'=>true,'dataset'=>$dataset['slug'],'title'=>$dataset['title'],'updated_on'=>$dataset['updated_on'],'fields'=>json_decode($dataset['fields'],true),'items'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
