<?php
declare(strict_types=1);
/**
 * Replace only the two exact seeded DOCX versions after the title-style repair.
 * Default mode is read-only preview; --apply performs the guarded replacement.
 * Run only after backing up both the database and public-content storage.
 */
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$apply=in_array('--apply',$argv,true);
$items=[
 ['management-bid-review-form','입찰공고 검토 체크리스트','fecad816bbbff087597af9dd68e5489d8c5220117ed19cb0c05c395fc421b795'],
 ['management-contract-handover-form','계약 업무 인수인계서','2c4d1acd3dca767a7678937935ac55a1026ed514675680ef1ef89415849ef6c8'],
];
$srcDir=realpath(APP_ROOT.'/database/seed-assets/management-guides');
$dstDir=realpath(APP_ROOT.'/storage/public-content');
if (!$srcDir || !$dstDir) { throw new RuntimeException('관리 서식 원본 또는 공개자료 저장소가 없습니다.'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-management-docx-update'])->fetchColumn()!==1) { throw new RuntimeException('서식 갱신 잠금을 얻지 못했습니다.'); }
$counts=['replace'=>0,'already_current'=>0,'preserved'=>0]; $details=[];
try {
 foreach ($items as [$key,$title,$expectedOld]) {
  $source=realpath($srcDir.'/'.$key.'.docx');
  if (!$source || dirname($source)!==$srcDir || !is_file($source)) { throw new RuntimeException('서식 원본을 찾을 수 없습니다: '.$key); }
  $sourceHash=hash_file('sha256',$source);$sourceSize=filesize($source);
  if (!is_string($sourceHash) || !$sourceSize || $sourceHash===$expectedOld) { throw new RuntimeException('갱신할 원본을 확인해 주세요: '.$key); }
  $backup=null;$temp=null;$replaced=false;
  try {
   if ($apply) { $pdo->beginTransaction(); }
   $sql="SELECT c.id AS content_id,c.kind,c.category,c.title,f.id AS file_id,f.original_filename,f.stored_filename,f.mime_type,f.file_size FROM public_content c JOIN public_content_files f ON f.content_id=c.id AND f.purpose='attachment' WHERE c.seed_key=?".($apply?' FOR UPDATE':'');
   $rows=query($sql,[$key])->fetchAll();
   if (count($rows)!==1) {
    if ($apply) { $pdo->rollBack(); }
    $counts['preserved']++;$details[]=['key'=>$key,'status'=>'preserved','reason'=>'missing_or_ambiguous_record'];continue;
   }
   $row=$rows[0];$stored='seed-'.$key.'-attachment.docx';$mime='application/vnd.openxmlformats-officedocument.wordprocessingml.document';
   if ($row['kind']!=='form' || $row['category']!=='업무안내' || $row['title']!==$title || $row['stored_filename']!==$stored || $row['original_filename']!==$title.'.docx' || $row['mime_type']!==$mime) {
    if ($apply) { $pdo->rollBack(); }
    $counts['preserved']++;$details[]=['key'=>$key,'status'=>'preserved','reason'=>'changed_file_relationship'];continue;
   }
   $target=$dstDir.'/'.$stored;
   if (is_link($target) || !is_file($target) || realpath($target)!==$target) {
    if ($apply) { $pdo->rollBack(); }
    $counts['preserved']++;$details[]=['key'=>$key,'status'=>'preserved','reason'=>'missing_or_unsafe_file'];continue;
   }
   $actualHash=hash_file('sha256',$target); $actualSize=filesize($target);
   if ($actualHash===$sourceHash && (int)$row['file_size']===$sourceSize && $actualSize===$sourceSize) {
    if ($apply) { $pdo->rollBack(); }
    $counts['already_current']++;$details[]=['key'=>$key,'status'=>'already_current'];continue;
   }
   if ($actualHash!==$expectedOld || (int)$row['file_size']!==$actualSize) {
    if ($apply) { $pdo->rollBack(); }
    $counts['preserved']++;$details[]=['key'=>$key,'status'=>'preserved','reason'=>'changed_file_or_size'];continue;
   }
   if (!$apply) { $counts['replace']++;$details[]=['key'=>$key,'status'=>'ready'];continue; }

   // Keep the prior bytes beside the destination before atomically renaming
   // the replacement. If any later DB operation fails, restore those bytes.
   $backup=tempnam($dstDir,'.management-old-');$temp=tempnam($dstDir,'.management-new-');
   if (!$backup || !$temp || !copy($target,$backup) || !copy($source,$temp)) { throw new RuntimeException('서식 교체 준비에 실패했습니다: '.$key); }
   if (hash_file('sha256',$backup)!==$expectedOld || hash_file('sha256',$temp)!==$sourceHash || hash_file('sha256',$target)!==$expectedOld) { throw new RuntimeException('서식 교체 중 파일이 변경됐습니다: '.$key); }
   $mode=fileperms($target); if ($mode!==false) { chmod($temp,$mode & 0777); }
   if (!rename($temp,$target)) { throw new RuntimeException('서식 교체에 실패했습니다: '.$key); }
   $temp=null;$replaced=true;
   $stmt=$pdo->prepare('UPDATE public_content_files SET file_size=? WHERE id=? AND content_id=? AND file_size=?');
   $stmt->execute([$sourceSize,(int)$row['file_id'],(int)$row['content_id'],(int)$row['file_size']]);
   // MySQL reports zero changed rows if size stays equal; row was locked and
   // association validated, so this is acceptable when sizes match.
   if ($stmt->rowCount()!==1 && (int)$row['file_size']!==$sourceSize) { throw new RuntimeException('서식 메타데이터 갱신에 실패했습니다: '.$key); }
   $pdo->commit();
   $replaced=false;
   $cleanupWarning=null;
   if (is_file($backup) && !unlink($backup)) { $cleanupWarning='임시 백업 정리가 필요합니다: '.$backup; }
   $backup=null;$counts['replace']++;
   $details[]=['key'=>$key,'status'=>'replaced','cleanup_warning'=>$cleanupWarning];
  } catch (Throwable $error) {
   if ($pdo->inTransaction()) { $pdo->rollBack(); }
   if ($replaced && $backup && is_file($backup)) {
    if (!rename($backup,$target)) { throw new RuntimeException('서식 복원에 실패했습니다. 기존 파일 백업: '.$backup,0,$error); }
    $backup=null;
   }
   if ($temp && is_file($temp)) { @unlink($temp); }
   if ($backup && is_file($backup)) { @unlink($backup); }
   throw $error;
  }
 }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-management-docx-update']); }
echo json_encode(['mode'=>$apply?'apply':'preview','counts'=>$counts,'items'=>$details],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
