<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Each publication is imported once; administrator edits, unpublishing and deletion remain intact.
$items=[
 ['news-accessibility','브로슈어','모두를 위한 공항 이용 안내','이동 준비부터 공항 내 시설 이용, 가족 동반과 도움이 필요할 때 확인할 사항까지 정리한 안내서입니다.','2026-10-28'],
 ['news-local-stories','매거진','공항과 지역의 이야기','지역 문화와 공항에서 일하는 사람들, 함께 배우고 자원을 아끼는 일상을 소개합니다.','2026-10-26'],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/news-publications');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing publication source files'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public content storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-news-publications-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain publication seed lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as [$key,$category,$title,$body,$published]) {
  $marker='news-publication-v1-'.$key;
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++; continue; }
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) {
   query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]); $skipped++; continue;
  }
  if (query("SELECT 1 FROM public_content WHERE kind='publication' AND BINARY title=BINARY ?",[$title])->fetchColumn()) { $ambiguous++; continue; }
  $assets=[
   ['cover',$key.'-cover.jpg',$title.' 표지.jpg','image/jpeg'],
   ['attachment',$key.'.pdf',$title.'.pdf','application/pdf'],
  ];
  $copies=[];$files=[];
  try {
   foreach($assets as [$purpose,$basename,$original,$mime]) {
    $source=realpath($sourceDir.'/'.$basename);
    if (!$source || dirname($source)!==$sourceDir || !is_file($source)) { throw new RuntimeException('Missing publication file: '.$key); }
    $stored='seed-'.$key.'-'.$purpose.'.'.pathinfo($basename,PATHINFO_EXTENSION);$target=$destination.'/'.$stored;
    if (file_exists($target) || is_link($target)) {
     if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { throw new RuntimeException('Existing publication file differs: '.$stored); }
    } else {
     if (!copy($source,$target)) { throw new RuntimeException('Unable to copy publication'); }
     $copies[]=$target;
    }
    $files[]=[$purpose,$original,$stored,$mime,filesize($target)];
   }
   $pdo->beginTransaction();
   query('INSERT INTO public_content(seed_key,kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,?,1)',[$key,'publication',$category,$title,$body,$published]);
   $id=(int)$pdo->lastInsertId();
   foreach($files as [$purpose,$original,$stored,$mime,$size]) {
    query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,$purpose,$original,$stored,$mime,$size]);
   }
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $pdo->commit();$imported++;
  } catch(Throwable $error) {
   if ($pdo->inTransaction()) { $pdo->rollBack(); }
   foreach($copies as $copy) { @unlink($copy); }
   throw $error;
  }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-news-publications-seed']); }
echo "News publications: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
