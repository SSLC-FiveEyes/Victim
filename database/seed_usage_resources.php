<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Independent markers preserve edits, unpublishing and deletion.
$items=[
 ['usage-privacy-guide','form','이용안내','개인정보 처리와 회원정보 안내','회원정보와 계정 복구, 문의 공개 범위 및 접속 기록을 안내합니다.','usage-privacy-guide','pdf'],
 ['usage-video-policy-guide','form','이용안내','영상정보 서비스 범위 안내','누리집에서 제공하는 영상 자료와 고정형 영상정보처리기기 관련 서비스 범위를 안내합니다.','usage-video-policy-guide','pdf'],
 ['usage-email-policy-guide','form','이용안내','이메일 주소 이용 안내','회원 이메일 입력과 이메일 주소 이용에 관한 사항을 안내합니다.','usage-email-policy-guide','pdf'],
 ['usage-service-charter-guide','form','이용안내','고객서비스 이용 안내','공개 자료와 고객의 소리, 이용 신청 내역 확인 방법을 안내합니다.','usage-service-charter-guide','pdf'],
 ['usage-service-question-form','form','이용안내','서비스 문의 정리 서식','문의할 화면과 확인 내용, 공개 여부를 정리하는 서식입니다.','usage-service-question-form','docx'],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/usage-guides');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing usage guide sources'); }
if (is_link($destination)) { throw new RuntimeException('Public storage cannot be a symlink'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-usage-resource-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain participation seed lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as [$key,$kind,$category,$title,$body,$asset,$extension]) {
  $marker='usage-v1-'.$key;
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++;continue; }
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) {query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);$skipped++;continue;}
  if (query('SELECT 1 FROM public_content WHERE kind=? AND BINARY title=BINARY ?',[$kind,$title])->fetchColumn()) { $ambiguous++;continue; }
  $source=realpath($sourceDir.'/'.$asset.'.'.$extension);
  if (!$source || dirname($source)!==$sourceDir || !is_file($source) || is_link($sourceDir.'/'.$asset.'.'.$extension)) {throw new RuntimeException('Missing usage resource '.$key);}
  $stored='seed-'.$key.'-attachment.'.$extension;$target=$destination.'/'.$stored;$created=false;
  if (file_exists($target) || is_link($target)) {
   if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) {throw new RuntimeException('Existing usage file differs: '.$stored);}
  } else {
   // Exclusive creation avoids overwriting a file created concurrently.
   $out=@fopen($target,'xb');
   if ($out===false) {throw new RuntimeException('Unable to create usage resource without overwriting');}
   $created=true;
   $in=fopen($source,'rb');
   if ($in===false) {fclose($out);@unlink($target);throw new RuntimeException('Unable to read usage resource');}
   $copied=stream_copy_to_stream($in,$out);fclose($in);fclose($out);
   if ($copied===false || $copied!==filesize($source)) {@unlink($target);throw new RuntimeException('Unable to copy usage resource');}
  }
  try {
   $pdo->beginTransaction();
   query('INSERT INTO public_content(seed_key,kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,?,1)',[$key,$kind,$category,$title,str_replace('\\n',"\n",$body),'2026-10-29']);
   $id=(int)$pdo->lastInsertId();
   $mime=$extension==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
   query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,'attachment',$title.'.'.$extension,$stored,$mime,filesize($target)]);
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $pdo->commit();$imported++;
  } catch (Throwable $e) {
   if ($pdo->inTransaction()) {$pdo->rollBack();}
   if ($created && is_file($target) && !is_link($target) && hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) {@unlink($target);}
   throw $e;
  }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-usage-resource-seed']); }
echo "Usage resources: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
