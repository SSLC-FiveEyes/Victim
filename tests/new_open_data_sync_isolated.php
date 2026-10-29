<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli' || getenv('AIRPORT_TEST_DISPOSABLE')!=='1' || !in_array('--confirm-isolated-test-db',$argv,true)) {fwrite(STDERR,"Disposable DB confirmation required.\n");exit(2);}
$uuid=null;foreach($argv as $arg)if(str_starts_with($arg,'--expected-server-uuid='))$uuid=substr($arg,23);
if(!is_string($uuid)||!preg_match('/^[a-f0-9-]{36}$/iD',$uuid))exit(2);
require '/var/www/airport/app/bootstrap.php';require APP_ROOT.'/app/open-data-provenance.php';
if(!hash_equals(strtolower($uuid),strtolower((string)db()->query('SELECT @@server_uuid')->fetchColumn())))throw new RuntimeException('Incorrect DB');
function ensure(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
function script(string $name,bool $apply=false):string {$cmd=[PHP_BINARY,APP_ROOT.'/'.$name];if($apply)$cmd[]='--apply';$p=proc_open($cmd,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,APP_ROOT);ensure(is_resource($p),'Process failed');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);ensure(proc_close($p)===0,$err);return $out;}
$edited='airport-service-categories';$deleted='customer-inquiry-statistics';$collision='environment-campaigns';
query('UPDATE dataset_catalog SET description=? WHERE slug=?',['운영자가 수정한 설명',$edited]);
$did=query('SELECT id FROM dataset_catalog WHERE slug=?',[$deleted])->fetchColumn();ensure((bool)$did,'Missing dataset to delete');
query('DELETE FROM dataset_records WHERE dataset_id=?',[$did]);query('DELETE FROM dataset_catalog WHERE id=?',[$did]);
$oldid=query('SELECT id FROM dataset_catalog WHERE slug=?',[$collision])->fetchColumn();ensure((bool)$oldid,'Missing collision fixture');
query('DELETE FROM dataset_records WHERE dataset_id=?',[$oldid]);query('DELETE FROM dataset_catalog WHERE id=?',[$oldid]);
query('DELETE FROM public_content_seed_markers WHERE seed_key IN (?,?)',['open-data-2026-v1-'.$collision,'open-dataset-owned-v1-'.$collision.'-'.$oldid]);
query('INSERT INTO dataset_catalog(slug,title,department,frequency,updated_on,description,fields) VALUES(?,?,?,?,?,?,?)',[$collision,'환경 캠페인 활동목록','사용자','변경 시','2026-10-29','사용자 자료','{"other":"다른 항목"}']);
$imposter=(int)db()->lastInsertId();query('INSERT INTO dataset_records(dataset_id,position,payload) VALUES(?,?,?)',[$imposter,0,'{"other":"유지"}']);
$post=query('SELECT id FROM public_posts WHERE category=? AND title=?',['공공데이터','지역공항 서비스 분류 자료'])->fetchColumn();ensure((bool)$post,'Missing post');
query('UPDATE public_posts SET body=? WHERE id=?',['운영자가 수정한 게시물',$post]);
script('database/seed_new_open_datasets.php');
ensure(query('SELECT description FROM dataset_catalog WHERE slug=?',[$edited])->fetchColumn()==='운영자가 수정한 설명','Dataset edit overwritten');
ensure(!query('SELECT id FROM dataset_catalog WHERE slug=?',[$deleted])->fetchColumn(),'Deleted dataset recreated');
$ds=query('SELECT id,slug,title,fields FROM dataset_catalog WHERE id=?',[$imposter])->fetch();ensure($ds && !new_open_dataset_matches($ds,$collision,'환경 캠페인 활동목록'),'Collision accepted');
ensure(query('SELECT description FROM dataset_catalog WHERE id=?',[$imposter])->fetchColumn()==='사용자 자료','Collision overwritten');
$result=json_decode(script('scripts/sync-open-data-posts-2026-10-29.php',true),true,512,JSON_THROW_ON_ERROR);
ensure($result['counts']['dataset_unavailable']>=2 && $result['counts']['preserved_edited']>=1,'Missing guards in sync');
ensure(query('SELECT body FROM public_posts WHERE id=?',[$post])->fetchColumn()==='운영자가 수정한 게시물','Post edit overwritten');
echo "PASS: dataset edited/deleted/collision and edited post preserved; unowned dataset rejected\n";
