<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$stories=[
 ['airport-journey','공항 풍경','하늘공항의 하루','공항에 도착하는 순간부터 대합실과 주변 풍경까지, 사진과 자막으로 공항의 하루를 소개합니다.','airport-hero.png',['공항으로 이어지는 길, 여행의 시작입니다.','여객터미널에서 필요한 안내를 확인합니다.','공항과 지역이 함께하는 풍경을 만나보세요.']],
 ['airport-facilities','시설 안내','편안한 공항 이용을 위한 공간','주차장과 가족휴게공간, 회의공간을 사진으로 살펴보고 이용 전 확인할 사항을 소개합니다.','airport-parking.png',['주차 후에는 안내된 보행로를 따라 이동합니다.','가족휴게공간에서 잠시 쉬어갈 수 있습니다.','회의공간의 이용 조건을 미리 확인해 주세요.']],
 ['airport-together','공항 이야기','공항에서 만나는 배움과 안전','공항교실과 문화 활동, 시설 점검의 모습을 사진과 자막으로 소개합니다.','airport-culture.png',['공항교실에서 공항의 역할을 알아봅니다.','공용 공간에서는 다양한 문화 활동을 만납니다.','시설을 살피는 일은 안전한 공항의 시작입니다.']],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/news-videos');
$destination=APP_ROOT.'/storage/public-videos';
if ($sourceDir===false) { throw new RuntimeException('Missing news video sources'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create video storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-news-video-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to acquire video seed lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($stories as [$key,$category,$title,$body,$cover,$lines]) {
  $marker='news-video-v1-'.$key;
  if (query('SELECT 1 FROM news_video_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++;continue; }
  if (query('SELECT 1 FROM news_videos WHERE seed_key=?',[$key])->fetchColumn()) { query('INSERT IGNORE INTO news_video_seed_markers(seed_key) VALUES(?)',[$marker]);$skipped++;continue; }
  if (query('SELECT 1 FROM news_videos WHERE BINARY title=BINARY ?',[$title])->fetchColumn()) { $ambiguous++;continue; }
  $source=realpath($sourceDir.'/'.$key.'.mp4');
  if (!$source || dirname($source)!==$sourceDir || !is_file($source)) { throw new RuntimeException('Missing video source'); }
  $stored='seed-news-'.$key.'.mp4';$target=$destination.'/'.$stored;$created=false;
  if (file_exists($target) || is_link($target)) { if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { throw new RuntimeException('Existing video file differs'); } }
  else { if (!copy($source,$target)) { throw new RuntimeException('Unable to copy video'); } $created=true; }
  $vtt="WEBVTT\n\n00:00:00.000 --> 00:00:04.000\n".$lines[0]."\n\n00:00:04.000 --> 00:00:08.000\n".$lines[1]."\n\n00:00:08.000 --> 00:00:12.000\n".$lines[2]."\n";
  try {
   $pdo->beginTransaction();
   query('INSERT INTO news_videos(seed_key,category,title,body,transcript,captions_vtt,cover_filename,stored_filename,published_on,is_published) VALUES(?,?,?,?,?,?,?,?,?,1)',[$key,$category,$title,$body,implode("\n",$lines),$vtt,$cover,$stored,'2026-10-29']);
   query('INSERT INTO news_video_seed_markers(seed_key) VALUES(?)',[$marker]);
   $pdo->commit();$imported++;
  } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack();if ($created) @unlink($target);throw $e; }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-news-video-seed']); }
echo "News videos: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
