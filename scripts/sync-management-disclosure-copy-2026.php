<?php
declare(strict_types=1);
/** Remove only the original repeated note. Preview is read-only; --apply preserves edited posts. */
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$apply=in_array('--apply',$argv,true);
$updates=json_decode((string)file_get_contents(APP_ROOT.'/database/management-disclosure-copy-update-2026.json'),true,512,JSON_THROW_ON_ERROR);
if (!is_array($updates) || count($updates)!==12) { throw new RuntimeException('Invalid management disclosure copy plan'); }
$summary=['update'=>0,'already_current'=>0,'preserved_edited'=>0,'missing_or_ambiguous'=>0];
if ($apply) { db()->beginTransaction(); }
try {
 foreach ($updates as $entry) {
  $rows=query('SELECT id,body FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?'.($apply?' FOR UPDATE':''),[$entry['category'],$entry['title'],$entry['published_on']])->fetchAll();
  if (count($rows)!==1) { $summary['missing_or_ambiguous']++; continue; }
  $row=$rows[0];
  if ($row['body']===$entry['new']) { $summary['already_current']++; continue; }
  if ($row['body']!==$entry['old']) { $summary['preserved_edited']++; continue; }
  $summary['update']++;
  if ($apply) { query('UPDATE public_posts SET body=? WHERE id=? AND BINARY body=BINARY ?',[$entry['new'],(int)$row['id'],$entry['old']]); }
 }
 if ($apply) { db()->commit(); }
 echo json_encode(['mode'=>$apply?'apply':'preview','counts'=>$summary],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
} catch(Throwable $e) { if (db()->inTransaction()) { db()->rollBack(); } throw $e; }
