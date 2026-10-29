<?php
declare(strict_types=1);
/** Only in a disposable cloned DB; this test temporarily edits and duplicates posts. */
if (PHP_SAPI!=='cli' || getenv('AIRPORT_TEST_DISPOSABLE')!=='1' || !in_array('--confirm-isolated-test-db',$argv,true)) { fwrite(STDERR,"Disposable DB confirmation required.\n"); exit(2); }
$uuid=null; foreach ($argv as $arg) if (str_starts_with($arg,'--expected-server-uuid=')) $uuid=substr($arg,23);
if (!is_string($uuid) || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$uuid)) {fwrite(STDERR,"Independently verify and provide server UUID.\n");exit(2);}
$root=is_file('/var/www/airport/app/bootstrap.php')?'/var/www/airport':dirname(__DIR__);require_once $root.'/app/bootstrap.php';$db=db();
if (!hash_equals(strtolower($uuid),strtolower((string)$db->query('SELECT @@server_uuid')->fetchColumn()))) {fwrite(STDERR,"Incorrect DB server UUID.\n");exit(2);}
function expect(bool $x,string $m): void {if (!$x) throw new RuntimeException($m);}
function run_sync(bool $apply): array {global $root;$args=[PHP_BINARY,$root.'/scripts/sync-post-editorial-2026-10-29.php'];if($apply)$args[]='--apply';$p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);expect(is_resource($p),'proc_open');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);expect(proc_close($p)===0,'sync failed: '.$err);return json_decode($out,true,512,JSON_THROW_ON_ERROR);}
$manifest=json_decode(file_get_contents($root.'/database/public-post-editorial-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
$source=json_decode(file_get_contents($root.'/database/content.json'),true,512,JSON_THROW_ON_ERROR)['posts'];
$indexed=[];foreach($source as $item)$indexed[$item['title']]=$item;
$names=['여객 안내표지 정비 용역 공고','공용 라운지 조명 개선 공사 공고','교통광장 안내 키오스크 구매 공고'];$items=[];
foreach($names as $name){$match=array_values(array_filter($manifest,fn($v)=>$v['title']===$name));expect(count($match)===1 && isset($indexed[$name]),'Fixture missing');$item=$match[0];expect(hash('sha256',$indexed[$name]['body'])===$item['expected_sha256'],'Fixture hash');$rows=query('SELECT id,body,closes_on FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?',[$item['category'],$name,$item['published_on']])->fetchAll();expect(count($rows)===1,'Fixture ambiguous');$items[]=['id'=>(int)$rows[0]['id'],'old'=>$indexed[$name]['body'],'original'=>$rows[0]['body'],'new'=>$item['new'],'close'=>$rows[0]['closes_on']];}
$dupe=null;
try {
 query('UPDATE public_posts SET body=? WHERE id=?',['TEST: 편집된 게시물',$items[0]['id']]);
 query('UPDATE public_posts SET body=? WHERE id=?',[$items[1]['old'],$items[1]['id']]);
 query('UPDATE public_posts SET body=? WHERE id=?',[$items[2]['old'],$items[2]['id']]);
 query('INSERT INTO public_posts(category,title,body,published_on,closes_on) SELECT category,title,body,published_on,closes_on FROM public_posts WHERE id=?',[$items[2]['id']]);$dupe=(int)$db->lastInsertId();
 $preview=run_sync(false);expect($preview['counts']['preserved_edited']>=1 && $preview['counts']['missing_or_ambiguous']>=1 && $preview['counts']['update']>=1,'Preview did not identify cases');
 expect(query('SELECT body FROM public_posts WHERE id=?',[$items[1]['id']])->fetchColumn()===$items[1]['old'],'Preview changed content');
 run_sync(true);
 expect(query('SELECT body FROM public_posts WHERE id=?',[$items[0]['id']])->fetchColumn()==='TEST: 편집된 게시물','Edited content overwritten');
 expect(query('SELECT body FROM public_posts WHERE id=?',[$items[1]['id']])->fetchColumn()===$items[1]['new'],'Unmodified content not updated');
 expect(query('SELECT body FROM public_posts WHERE id=?',[$items[2]['id']])->fetchColumn()===$items[2]['old'],'Ambiguous content overwritten');
 run_sync(true);expect(query('SELECT body FROM public_posts WHERE id=?',[$items[1]['id']])->fetchColumn()===$items[1]['new'],'Reapplication changed content');
 query('DELETE FROM public_posts WHERE id=?',[$dupe]);$dupe=null;
 query('UPDATE public_posts SET body=?, closes_on=? WHERE id=?',[$items[1]['old'],'2029-12-31',$items[1]['id']]);
 run_sync(true);expect(query('SELECT body FROM public_posts WHERE id=?',[$items[1]['id']])->fetchColumn()===$items[1]['old'],'Changed date overwritten');
 echo "PASS: 게시물 원고 미리보기, 적용, 반복, 수정·중복·일정 변경 보존\n";
} finally {
 if($dupe!==null)query('DELETE FROM public_posts WHERE id=?',[$dupe]);
 foreach($items as $item)query('UPDATE public_posts SET body=?, closes_on=? WHERE id=?',[$item['original'],$item['close'],$item['id']]);
}
