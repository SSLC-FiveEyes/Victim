<?php
declare(strict_types=1);
/** Preview by default; apply only a uniquely matched, unchanged seed post. */
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/app/bootstrap.php';
$apply=isset(getopt('', ['apply'])['apply']);
$items=json_decode((string)file_get_contents(APP_ROOT.'/database/public-post-editorial-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
if (!is_array($items)) throw new UnexpectedValueException('Invalid post manifest');
$stats=['update'=>0,'already_current'=>0,'preserved_edited'=>0,'missing_or_ambiguous'=>0];
$details=[]; $db=db();
try {
 if ($apply) $db->beginTransaction();
 foreach ($items as $item) {
  foreach (['category','title','published_on','expected_sha256','new'] as $field) if (!isset($item[$field]) || !is_string($item[$field])) throw new UnexpectedValueException('Invalid manifest field '.$field);
  if (!array_key_exists('closes_on',$item) || !preg_match('/^[a-f0-9]{64}$/D',$item['expected_sha256'])) throw new UnexpectedValueException('Invalid expected state');
  $select=$db->prepare('SELECT id,body,closes_on FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?'.($apply?' FOR UPDATE':''));
  $select->execute([$item['category'],$item['title'],$item['published_on']]); $rows=$select->fetchAll();
  if (count($rows)!==1) { $stats['missing_or_ambiguous']++; $details[]=$item['title'].' (없거나 중복)'; continue; }
  $row=$rows[0];
  if ($row['closes_on']!==$item['closes_on']) { $stats['preserved_edited']++; $details[]=$item['title'].' (일정 변경)'; continue; }
  if ($row['body']===$item['new']) { $stats['already_current']++; continue; }
  if (!hash_equals($item['expected_sha256'],hash('sha256',$row['body']))) { $stats['preserved_edited']++; $details[]=$item['title'].' (본문 변경)'; continue; }
  $stats['update']++;
  if ($apply) {
   $update=$db->prepare('UPDATE public_posts SET body=? WHERE id=? AND BINARY body=BINARY ?');
   $update->execute([$item['new'],$row['id'],$row['body']]);
   if ($update->rowCount()!==1) throw new RuntimeException('Post changed concurrently: '.$item['title']);
  }
 }
 if ($apply) $db->commit();
 echo json_encode(['mode'=>$apply?'apply':'preview','counts'=>$stats,'preserved'=>$details],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT).PHP_EOL;
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
