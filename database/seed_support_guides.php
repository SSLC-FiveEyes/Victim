<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Independently versioned records; never restore deleted or overwrite edited content.
$items = [
 ['support-access-guide','보호구역 출입 절차 안내서','보호구역 출입 준비와 이용 중 준수사항, 반납 확인을 안내합니다.','pdf'],
 ['support-fee-guide','공항시설 사용료 안내서','시설 사용료 확인과 후불 협의 시 검토할 항목을 안내합니다.','pdf'],
 ['support-lease-guide','임대시설 이용 안내서','임대시설 이용 전 확인할 공간과 조건을 안내합니다.','pdf'],
 ['support-movement-guide','이동지역 안전과 장애물 관리 안내서','이동지역 작업과 장애물 검토 시 확인할 사항을 안내합니다.','pdf'],
 ['support-safety-guide','공항 안전관리 안내서','위험요인 확인과 평가, 개선 및 결과 공유 절차를 안내합니다.','pdf'],
 ['support-safety-metrics-guide','안전성과지표 관리 안내서','안전성과지표의 정의와 검토, 공개 시 유의사항을 안내합니다.','pdf'],
 ['support-report-guide','안전 제보 기록 작성 안내서','위험 상황을 사실 중심으로 기록하는 방법을 안내합니다.','pdf'],
 ['support-technology-guide','공항기술 협력 안내서','공항기술 소개와 협력 검토 시 확인할 사항을 안내합니다.','pdf'],
 ['support-fire-guide','공항소방 예방 및 대피 안내서','비상구 확인과 위험 발견 시 대피 원칙을 안내합니다.','pdf'],
 ['support-billing-guide','전자고지와 정기권 확인 안내서','고지 내용과 정기권 이용 조건의 확인 항목을 안내합니다.','pdf'],
 ['support-rules-guide','사규 열람 및 개정 의견 안내서','사규와 개정 예정안 확인 및 의견 정리 방법을 안내합니다.','pdf'],
 ['support-access-checklist','출입 업무 준비 체크리스트','출입이 필요한 업무의 준비 항목을 기록하는 서식입니다.','docx'],
 ['support-facility-check-form','시설사용 확인 서식','시설 이용 전 범위와 확인 사항을 기록하는 서식입니다.','docx'],
 ['support-report-form','안전 제보 메모 서식','관찰한 위험 상황과 후속 확인 사항을 정리하는 서식입니다.','docx'],
 ['support-rules-comment-form','사규 개정 의견 정리 서식','규정이나 개정 예정안의 조항과 의견을 정리하는 서식입니다.','docx'],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/support-guides');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing support guide source files'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-support-guide-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain support guide import lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as [$key,$title,$body,$extension]) {
  $marker='support-guide-v1-'.$key;
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++; continue; }
  // If a matching seed key already exists, preserve it and mark this seed handled.
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) {
   query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
   $skipped++; continue;
  }
  // Do not create a duplicate if an independently managed title is already present.
  if (query("SELECT 1 FROM public_content WHERE kind='form' AND BINARY title=BINARY ?",[$title])->fetchColumn()) { $ambiguous++; continue; }
  $source=realpath($sourceDir.'/'.$key.'.'.$extension);
  if (!$source || dirname($source)!==$sourceDir || !is_file($source)) { throw new RuntimeException('Missing support guide '.$key); }
  $stored='seed-'.$key.'-attachment.'.$extension; $target=$destination.'/'.$stored; $created=false;
  if (file_exists($target) || is_link($target)) {
   if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) { throw new RuntimeException('Existing support guide file differs: '.$stored); }
  } else {
   if (!copy($source,$target)) { throw new RuntimeException('Unable to copy support guide'); }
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
} finally { query('SELECT RELEASE_LOCK(?)',['airport-support-guide-seed']); }
echo "Support guide files: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
