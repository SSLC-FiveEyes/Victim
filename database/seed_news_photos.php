<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Public-only image seeds. Markers are independent of the content rows so
// operator edits, unpublishing and deletions survive subsequent imports.
$items=json_decode((string)file_get_contents(__DIR__.'/news-photos-2026.json'),true,512,JSON_THROW_ON_ERROR);
if (!is_array($items) || !array_is_list($items)) { throw new RuntimeException('Invalid news photo manifest'); }
$sourceDir=realpath(APP_ROOT.'/public/assets/images');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing public image source directory'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-news-photo-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain news photo import lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as $item) {
  if (!is_array($item) || !is_string($item['seed_key']??null) || !preg_match('/^news-photo-[a-z0-9-]{1,60}$/D',$item['seed_key'])
      || !in_array($item['category']??null,['공항 풍경','시설','주요 활동'],true)
      || !is_string($item['title']??null) || trim($item['title'])==='' || mb_strlen($item['title'])>200
      || !is_string($item['body']??null) || trim($item['body'])===''
      || !is_string($item['published_on']??null) || !preg_match('/^2026-10-(?:[0-2][0-9]|3[01])$/D',$item['published_on'])
      || !is_string($item['source']??null) || !preg_match('/^[a-z0-9-]+\.png$/D',$item['source'])) {
   throw new RuntimeException('Invalid news photo record');
  }
  $marker='news-photo-v1-'.$item['seed_key'];
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++; continue; }
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$item['seed_key']])->fetchColumn()) {
   query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]); $skipped++; continue;
  }
  if (query("SELECT 1 FROM public_content WHERE kind='photo' AND BINARY title=BINARY ?",[$item['title']])->fetchColumn()) { $ambiguous++; continue; }
  $source=realpath($sourceDir.'/'.$item['source']);
  if (!$source || dirname($source)!==$sourceDir || !is_file($source) || is_link($sourceDir.'/'.$item['source'])) { throw new RuntimeException('Missing or invalid image source'); }
  $info=getimagesize($source);
  if ($info===false || ($info['mime']??null)!=='image/png') { throw new RuntimeException('Invalid PNG image source'); }
  $stored='seed-'.$item['seed_key'].'-cover.png'; $target=$destination.'/'.$stored; $created=false;
  if (file_exists($target) || is_link($target)) {
   if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { throw new RuntimeException('Existing photo file differs: '.$stored); }
  } else {
   if (!copy($source,$target)) { throw new RuntimeException('Unable to copy public image'); }
   $created=true;
  }
  try {
   $pdo->beginTransaction();
   query('INSERT INTO public_content(seed_key,kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,?,1)',
    [$item['seed_key'],'photo',$item['category'],$item['title'],$item['body'],$item['published_on']]);
   $id=(int)$pdo->lastInsertId();
   query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',
    [$id,'cover',$item['title'].'.png',$stored,'image/png',filesize($target)]);
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $pdo->commit();$imported++;
  } catch (Throwable $error) {
   if ($pdo->inTransaction()) { $pdo->rollBack(); }
   if ($created && is_file($target) && !is_link($target) && hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { @unlink($target); }
   throw $error;
  }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-news-photo-seed']); }
echo "News photos: {$imported} imported, {$skipped} already applied, {$ambiguous} title collisions preserved.\n";
