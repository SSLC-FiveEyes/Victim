<?php
declare(strict_types=1);
/** Seed only absent datasets. Markers keep subsequent edits and deletions intact. */
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$datasets=json_decode((string)file_get_contents(__DIR__.'/new-open-datasets-2026.json'),true,512,JSON_THROW_ON_ERROR);
if (!is_array($datasets) || !array_is_list($datasets) || count($datasets)!==5) throw new UnexpectedValueException('Invalid dataset source');
$seen=[];
foreach($datasets as $data) {
 foreach(['slug','title','department','frequency','updated_on','description'] as $key) if (!isset($data[$key]) || !is_string($data[$key]) || $data[$key]==='') throw new UnexpectedValueException('Invalid dataset '.$key);
 if (!preg_match('/^[a-z0-9][a-z0-9-]{0,49}$/D',$data['slug']) || isset($seen[$data['slug']]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$data['updated_on'])) throw new UnexpectedValueException('Invalid dataset identity');
 $seen[$data['slug']]=true;
 if (!isset($data['fields'],$data['rows']) || !is_array($data['fields']) || array_is_list($data['fields']) || !count($data['fields']) || !is_array($data['rows']) || !array_is_list($data['rows']) || !count($data['rows'])) throw new UnexpectedValueException('Invalid dataset rows');
 foreach($data['fields'] as $key=>$label) if (!is_string($key) || !preg_match('/^[a-z][a-z0-9_]*$/D',$key) || !is_string($label) || $label==='') throw new UnexpectedValueException('Invalid dataset fields');
 foreach($data['rows'] as $row) {
  if (!is_array($row) || array_keys($row)!==array_keys($data['fields'])) throw new UnexpectedValueException('Dataset row fields differ from schema');
  foreach($row as $value) if (!is_string($value) && !is_int($value) && !is_float($value)) throw new UnexpectedValueException('Invalid dataset value');
 }
}
$pdo=db();$added=0;$preserved=0;$marked=0;$rowsAdded=0;
if ((int)query('SELECT GET_LOCK(?,30)',['airport-open-dataset-seed-2026'])->fetchColumn()!==1) throw new RuntimeException('Could not obtain dataset seed lock');
try {
 $pdo->beginTransaction();
 try {
  foreach($datasets as $data) {
   $marker='open-data-2026-v1-'.$data['slug'];
   if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $marked++;continue; }
   // Never take over a same-slug or same-title dataset, even if subsequently removed.
   $existing=query('SELECT id FROM dataset_catalog WHERE slug=? OR title=? FOR UPDATE',[$data['slug'],$data['title']])->fetchAll();
   if ($existing) { query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);$preserved++;continue; }
   query('INSERT INTO dataset_catalog(slug,title,department,frequency,updated_on,description,fields) VALUES(?,?,?,?,?,?,?)',[$data['slug'],$data['title'],$data['department'],$data['frequency'],$data['updated_on'],$data['description'],json_encode($data['fields'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
   $id=(int)$pdo->lastInsertId();
   foreach($data['rows'] as $position=>$row) query('INSERT INTO dataset_records(dataset_id,position,payload) VALUES(?,?,?)',[$id,$position,json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',['open-dataset-owned-v1-'.$data['slug'].'-'.$id]);
   $added++;$rowsAdded+=count($data['rows']);
  }
  $pdo->commit();
 } catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-open-dataset-seed-2026']); }
echo "Open datasets: {$added} added ({$rowsAdded} rows), {$marked} already marked, {$preserved} existing collisions preserved.\n";
