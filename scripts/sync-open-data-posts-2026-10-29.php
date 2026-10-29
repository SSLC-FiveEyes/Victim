<?php
declare(strict_types=1);
/** Preview or safely update untouched seeded descriptions when matching data exists. */
if (PHP_SAPI !== 'cli') exit(1);
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once APP_ROOT.'/app/open-data-provenance.php';
$apply=isset(getopt('', ['apply'])['apply']);
$items=json_decode((string)file_get_contents(APP_ROOT.'/database/open-data-post-update-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
if (!is_array($items)) throw new UnexpectedValueException('Invalid manifest');
$counts=['update'=>0,'already_current'=>0,'preserved_edited'=>0,'missing_or_ambiguous'=>0,'dataset_unavailable'=>0]; $details=[]; $db=db();
try {
 if ($apply) $db->beginTransaction();
 foreach ($items as $item) {
  foreach (['category','title','published_on','dataset_slug','dataset_title','new'] as $field) if (!is_string($item[$field]??null)) throw new UnexpectedValueException('Invalid '.$field);
  if (!array_key_exists('closes_on',$item) || !is_array($item['accepted_sha256']??null) || !$item['accepted_sha256']) throw new UnexpectedValueException('Invalid expected state');
  foreach ($item['accepted_sha256'] as $hash) if (!is_string($hash) || !preg_match('/^[a-f0-9]{64}$/D',$hash)) throw new UnexpectedValueException('Invalid hash');
  $dataset=query('SELECT id,slug,title,fields FROM dataset_catalog WHERE BINARY slug=BINARY ?',[$item['dataset_slug']])->fetch();
  if (!$dataset || !new_open_dataset_matches($dataset,$item['dataset_slug'],$item['dataset_title'])) { $counts['dataset_unavailable']++; $details[]=$item['title'].' (자료 확인 필요)'; continue; }
  $select=$db->prepare('SELECT id,body,closes_on FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?'.($apply?' FOR UPDATE':''));
  $select->execute([$item['category'],$item['title'],$item['published_on']]);$rows=$select->fetchAll();
  if (count($rows)!==1) { $counts['missing_or_ambiguous']++;$details[]=$item['title'].' (없거나 중복)';continue; }
  $row=$rows[0];
  if ($row['closes_on']!==$item['closes_on']) { $counts['preserved_edited']++;$details[]=$item['title'].' (일정 변경)';continue; }
  if ($row['body']===$item['new']) {$counts['already_current']++;continue;}
  $hash=hash('sha256',$row['body']);$matches=false;
  foreach($item['accepted_sha256'] as $accepted) { $matches=$matches || hash_equals($accepted,$hash); }
  if (!$matches) {$counts['preserved_edited']++;$details[]=$item['title'].' (본문 변경)';continue;}
  $counts['update']++;
  if ($apply) {
   $update=$db->prepare('UPDATE public_posts SET body=? WHERE id=? AND BINARY body=BINARY ?');$update->execute([$item['new'],$row['id'],$row['body']]);
   if ($update->rowCount()!==1) throw new RuntimeException('Post changed concurrently: '.$item['title']);
  }
 }
 if ($apply) $db->commit();
 echo json_encode(['mode'=>$apply?'apply':'preview','counts'=>$counts,'preserved'=>$details],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT).PHP_EOL;
} catch(Throwable $e) { if($db->inTransaction())$db->rollBack();throw $e; }
