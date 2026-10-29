<?php
declare(strict_types=1);
/* DESTRUCTIVE: use only with a disposable independently verified DB and storage.
 * docker compose ... exec -T -e AIRPORT_TEST_DISPOSABLE=1 web \
 *     php -- --confirm-isolated-test-db < tests/news_photo_seed_isolated.php
 */
if (PHP_SAPI!=='cli' || !in_array('--confirm-isolated-test-db',$argv??[],true) || getenv('AIRPORT_TEST_DISPOSABLE')!=='1') {
 fwrite(STDERR,"Refusing: isolated disposable DB/container/storage confirmation required.\n"); exit(2);
}
require_once '/var/www/airport/app/bootstrap.php';
function check_news_photo(bool $ok,string $message): void { if (!$ok) { throw new RuntimeException($message); } }
function run_news_photo_seed(): array {
 $process=proc_open([PHP_BINARY,APP_ROOT.'/database/seed_news_photos.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,APP_ROOT);
 if (!is_resource($process)) { throw new RuntimeException('Could not run photo seed'); }
 fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]);
 return [proc_close($process),$out,$err];
}
$items=json_decode((string)file_get_contents(APP_ROOT.'/database/news-photos-2026.json'),true,512,JSON_THROW_ON_ERROR);
check_news_photo(count($items)>=4,'Insufficient photo seed records');
[$status,$out,$err]=run_news_photo_seed();check_news_photo($status===0,'Initial import failed: '.$err.$out);
$count=(int)query("SELECT COUNT(*) FROM public_content WHERE kind='photo'")->fetchColumn();
[$status,$out,$err]=run_news_photo_seed();check_news_photo($status===0 && (int)query("SELECT COUNT(*) FROM public_content WHERE kind='photo'")->fetchColumn()===$count,'Repeated import changed count');
$ids=[];
foreach (array_slice($items,0,4) as $item) {
 $id=query('SELECT id FROM public_content WHERE seed_key=?',[$item['seed_key']])->fetchColumn();
 check_news_photo((bool)$id,'Seed photo missing');$ids[]=(int)$id;
}
query('UPDATE public_content SET body=?,is_published=0 WHERE id=?',['운영자 수정 사진 설명',$ids[0]]);
query('DELETE FROM public_content WHERE id=?',[$ids[1]]);
[$status,$out,$err]=run_news_photo_seed();check_news_photo($status===0,'Rerun failed');
$row=query('SELECT body,is_published FROM public_content WHERE id=?',[$ids[0]])->fetch();
check_news_photo($row && $row['body']==='운영자 수정 사진 설명' && (int)$row['is_published']===0,'Edited or unpublished photo changed');
check_news_photo(!(bool)query('SELECT 1 FROM public_content WHERE id=?',[$ids[1]])->fetchColumn(),'Deleted photo was restored');
query('DELETE FROM public_content WHERE id=?',[$ids[2]]);
query('DELETE FROM public_content_seed_markers WHERE seed_key=?',['news-photo-v1-'.$items[2]['seed_key']]);
query('INSERT INTO public_content(kind,category,title,body,published_on,is_published) VALUES(?,?,?,?,?,1)',
 ['photo',$items[2]['category'],$items[2]['title'],'독립 작성 사진 설명',$items[2]['published_on']]);
[$status,$out,$err]=run_news_photo_seed();check_news_photo($status===0,'Collision test failed');
$rows=query("SELECT body FROM public_content WHERE kind='photo' AND BINARY title=BINARY ?",[$items[2]['title']])->fetchAll();
check_news_photo(count($rows)===1 && $rows[0]['body']==='독립 작성 사진 설명','Independent title was overwritten');
check_news_photo(!(bool)query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',['news-photo-v1-'.$items[2]['seed_key']])->fetchColumn(),'Independent post was incorrectly claimed');
// A different file occupying the intended target is preserved and import fails closed.
query('DELETE FROM public_content WHERE id=?',[$ids[3]]);
query('DELETE FROM public_content_seed_markers WHERE seed_key=?',['news-photo-v1-'.$items[3]['seed_key']]);
$target=APP_ROOT.'/storage/public-content/seed-'.$items[3]['seed_key'].'-cover.png';
check_news_photo(file_put_contents($target,'operator-owned-different-file')!==false,'Could not arrange file conflict');
[$status,$out,$err]=run_news_photo_seed();
check_news_photo($status!==0 && file_get_contents($target)==='operator-owned-different-file','Different existing file was overwritten');
check_news_photo(!(bool)query('SELECT 1 FROM public_content WHERE seed_key=?',[$items[3]['seed_key']])->fetchColumn(),'Photo imported despite file conflict');
echo "PASS: photo repeat, edits, unpublishing, deletion, title and file collision preservation.\n";
echo "Disposable database and storage remain modified; destroy the test environment.\n";
