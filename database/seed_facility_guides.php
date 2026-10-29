<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$data=json_decode(file_get_contents(__DIR__.'/facility-guides-2026.json'),true,512,JSON_THROW_ON_ERROR);
$pdo=db(); $marker='facility-guides-v1';
if ((int)query('SELECT GET_LOCK(?,30)',['airport-facility-guides-seed'])->fetchColumn()!==1) { throw new RuntimeException('Could not acquire facility seed lock'); }
try {
 if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { echo "Facility guides already applied; existing data preserved.\n"; }
 elseif (query('SELECT 1 FROM dataset_catalog WHERE slug=?',[$data['slug']])->fetchColumn()) { echo "Facility dataset already exists; existing data preserved.\n"; }
 else {
  $pdo->beginTransaction();
  try {
   query('INSERT INTO dataset_catalog(slug,title,department,frequency,updated_on,description,fields) VALUES(?,?,?,?,?,?,?)',[$data['slug'],$data['title'],$data['department'],$data['frequency'],$data['updated_on'],$data['description'],json_encode($data['fields'],JSON_UNESCAPED_UNICODE)]);
   $id=(int)$pdo->lastInsertId();
   foreach($data['rows'] as $position=>$row) { query('INSERT INTO dataset_records(dataset_id,position,payload) VALUES(?,?,?)',[$id,$position,json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]); }
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]); $pdo->commit();
   echo 'Facility guides: '.count($data['rows'])." added.\n";
  } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-facility-guides-seed']); }
