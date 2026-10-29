<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// Independent markers preserve edits, unpublishing and deletion. Files copied for
// notices are distinct records from the related public form resources.
$items=[
 ['participation-inquiry-guide','form','고객참여','공항 이용 문의 작성 안내','문의 작성 전 확인할 정보와 진행 상태 확인 방법을 안내합니다.','participation-inquiry-guide','pdf'],
 ['participation-forms-guide','form','고객참여','고객참여 서식 이용 안내','목적에 맞는 자료를 찾고 작성할 때 확인할 사항을 안내합니다.','participation-forms-guide','pdf'],
 ['participation-voice-guide','form','고객참여','고객의 소리 게시판 이용 안내','공개·비밀 문의 작성과 확인 방법을 안내합니다.','participation-voice-guide','pdf'],
 ['participation-business-guide','form','기업지원','기업 규제와 애로 의견 정리 안내','업무상 불편과 개선 제안을 정리하는 방법을 안내합니다.','participation-business-guide','pdf'],
 ['participation-business-charter','form','기업지원','기업 의견 보호와 응대 원칙 안내','기업 의견에 대한 공정한 안내와 정보 보호 원칙을 설명합니다.','participation-business-charter','pdf'],
 ['participation-technology-guide','form','기업지원','중소기업 기술 제안 준비 안내','공항 현장에 적용할 기술을 소개할 때 확인할 사항을 정리합니다.','participation-technology-guide','pdf'],
 ['participation-survey-guide','form','고객참여','공항 서비스 의견 조사 안내','설문 대상과 기간, 문항 및 결과를 읽는 방법을 안내합니다.','participation-survey-guide','pdf'],
 ['participation-inquiry-form','form','고객참여','공항 이용 문의 정리 서식','이용 중 확인하고 싶은 상황과 요청사항을 정리하는 서식입니다.','participation-inquiry-form','docx'],
 ['participation-business-form','form','기업지원','기업 규제와 애로 의견 정리 서식','업무 관련 절차와 개선 의견을 정리하는 서식입니다.','participation-business-form','docx'],
 ['participation-notice-voice','notice','이용안내','고객의 소리 게시판 이용 안내','공항 이용에 관한 문의, 건의와 칭찬을 고객의 소리에서 작성할 수 있습니다.\n\n일반 회원은 공개 또는 비밀을 선택해 작성하고 나의 문의에서 진행 상태와 답변을 확인할 수 있습니다. 공개글은 다른 이용자도 볼 수 있으니 실제 개인정보는 적지 마세요.\n\n자세한 이용 방법은 첨부 안내서를 확인해 주세요.','participation-voice-guide','pdf'],
 ['participation-notice-inquiry','notice','이용안내','공항 이용 문의 작성 및 확인 방법 안내','문의할 공항과 시설, 발생한 상황과 확인하고 싶은 내용을 구분해 작성해 주세요.\n\n문의와 답변은 작성자의 나의 문의에서 확인할 수 있습니다. 일반 공개글에는 다른 이용자가 볼 수 있으므로 개인을 식별할 정보는 포함하지 마세요.\n\n공식 민원이나 정보공개청구는 해당 기관의 정식 접수 절차를 확인해 주세요.','participation-inquiry-guide','pdf'],
 ['participation-notice-business','notice','기업지원','기업 규제와 애로 의견 정리 자료 안내','공항 관련 업무 과정에서 살펴본 절차와 개선 의견을 정리할 수 있는 안내서를 제공합니다.\n\n현행 절차, 불편한 이유, 개선안과 예상 영향을 나누어 작성하고 비공개 자료나 개인정보를 공개 문서에 포함하지 마세요.\n\n이 자료는 의견 정리용이며 공식 기업 제안 접수나 심사와 연결되어 있지 않습니다.','participation-business-guide','pdf'],
];
$sourceDir=realpath(APP_ROOT.'/database/seed-assets/participation-guides');
$destination=APP_ROOT.'/storage/public-content';
if ($sourceDir===false) { throw new RuntimeException('Missing participation guide sources'); }
if (!is_dir($destination) && !mkdir($destination,0770,true) && !is_dir($destination)) { throw new RuntimeException('Unable to create public storage'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-participation-resource-seed'])->fetchColumn()!==1) { throw new RuntimeException('Unable to obtain participation seed lock'); }
$imported=0;$skipped=0;$ambiguous=0;
try {
 foreach ($items as [$key,$kind,$category,$title,$body,$asset,$extension]) {
  $marker='participation-v1-'.$key;
  if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { $skipped++;continue; }
  if (query('SELECT 1 FROM public_content WHERE seed_key=?',[$key])->fetchColumn()) {query('INSERT IGNORE INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);$skipped++;continue;}
  if (query('SELECT 1 FROM public_content WHERE kind=? AND BINARY title=BINARY ?',[$kind,$title])->fetchColumn()) { $ambiguous++;continue; }
  $source=realpath($sourceDir.'/'.$asset.'.'.$extension);
  if (!$source || dirname($source)!==$sourceDir || !is_file($source) || is_link($sourceDir.'/'.$asset.'.'.$extension)) {throw new RuntimeException('Missing participation resource '.$key);}
  $stored='seed-'.$key.'-attachment.'.$extension;$target=$destination.'/'.$stored;$created=false;
  if (file_exists($target) || is_link($target)) {
   if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256',$source),hash_file('sha256',$target))) {throw new RuntimeException('Existing participation file differs: '.$stored);}
  } else {if(!copy($source,$target)){throw new RuntimeException('Unable to copy participation resource');}$created=true;}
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
} finally { query('SELECT RELEASE_LOCK(?)',['airport-participation-resource-seed']); }
echo "Participation resources: {$imported} imported, {$skipped} already applied, {$ambiguous} ambiguous titles preserved.\n";
