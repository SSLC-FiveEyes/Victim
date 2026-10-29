<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Independently versioned records; never restore deleted or overwrite edited content.
$items = [
 ['management-direct-contract-guide','수의계약 공개항목 안내서','수의계약 공개자료를 확인할 때의 항목과 기준일, 개인정보 보호 범위를 정리한 안내서입니다.','pdf'],
 ['management-airport-leases-guide','공항별 임대현황 확인 안내서','공항별 공간 안내에서 위치·용도·기준일을 확인하는 방법을 정리한 안내서입니다.','pdf'],
 ['management-subcontract-guide','하도급계약 자료 확인 안내서','하도급 관련 공개자료의 사업 범위와 확인 항목을 정리한 안내서입니다.','pdf'],
 ['management-travel-guide','국외출장 공개자료 확인 안내서','국외출장 공개자료에서 목적·일정·결과를 확인하는 방법을 정리한 안내서입니다.','pdf'],
 ['management-bid-review-form','입찰공고 검토 체크리스트','공고 검토 내용과 후속 조치를 직접 기록할 수 있는 서식입니다.','docx'],
 ['management-contract-handover-form','계약 업무 인수인계서','진행 중인 계약 업무의 상태와 다음 확인 사항을 정리하는 서식입니다.','docx'],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/management-guides');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing management guide source files'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-management-guide-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain management guide import lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as [$key,$title,$body,$extension]) {
  $marker='management-guide-v1-'.$key;
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++; continue; }
  // If a matching seed key already exists, preserve it and mark this seed handled.
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) {
   query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $skipped++; continue;
  }
  // Do not create a duplicate if an independently managed title is already present.
  if (query("SELECT 1 FROM public_content WHERE kind='form' AND BINARY title=BINARY ?",[$title])->fetchColumn()) { $ambiguous++; continue; }
  $source=realpath($sourceDir.'/'.$key.'.'.$extension);
  if (!$source || dirname($source)!==$sourceDir || !is_file($source)) { throw new RuntimeException('Missing management guide '.$key); }
  $stored='seed-'.$key.'-attachment.'.$extension; $target=$destination.'/'.$stored; $created=false;
  if (file_exists($target) || is_link($target)) {
   if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { throw new RuntimeException('Existing management guide file differs: '.$stored); }
  } else {
   if (!copy($source,$target)) { throw new RuntimeException('Unable to copy management guide'); }
   $created=true;
  }
  try {
   $pdo->beginTransaction();
   query('INSERT INTO public_content(seed_key,kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,?,1)',[$key,'form','업무안내',$title,$body,'2026-10-29']);
   $id=(int)$pdo->lastInsertId();
   $mime=$extension==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
   query('INSERT INTO public_content_files(content_id,purpose,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?,?)',[$id,'attachment',$title.'.'.$extension,$stored,$mime,filesize($target)]);
   query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $pdo->commit();$imported++;
  } catch (Throwable $e) {
   if ($pdo->inTransaction()) { $pdo->rollBack(); }
   if ($created) { @unlink($target); }
   throw $e;
  }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-management-guide-seed']); }
echo "Management guide files: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
