<?php
declare(strict_types=1);
/**
 * DESTRUCTIVE TEST: rewrites seeded post bodies and temporarily adds a duplicate.
 * ONLY run inside a verified disposable cloned database, never the shared DB.
 * Both AIRPORT_TEST_DISPOSABLE=1 and --confirm-isolated-test-db are mandatory.
 * --expected-server-uuid=<uuid> must match a UUID independently obtained from
 * the operator-verified isolated server. These guards cannot prove isolation.
 * Dispose of the entire test DB if interrupted; automatic cleanup is best effort.
 */
if (PHP_SAPI!=='cli' || getenv('AIRPORT_TEST_DISPOSABLE')!=='1' || !in_array('--confirm-isolated-test-db',$argv,true)) {
    fwrite(STDERR,"Refusing test: disposable DB confirmation and environment flag required.\n"); exit(2);
}
$expected=null;
foreach ($argv as $arg) { if (str_starts_with($arg,'--expected-server-uuid=')) { $expected=substr($arg,23); } }
if (!is_string($expected) || !preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$expected)) {
    fwrite(STDERR,"Refusing test: supply independently verified --expected-server-uuid=<uuid>.\n"); exit(2);
}
$root=is_file('/var/www/airport/app/bootstrap.php')?'/var/www/airport':dirname(__DIR__);
require_once $root.'/app/bootstrap.php';
$pdo=db();
$actual=$pdo->query('SELECT @@server_uuid')->fetchColumn();
if (!is_string($actual) || !hash_equals(strtolower($expected),strtolower($actual))) {
    fwrite(STDERR,"Refusing test: database server UUID does not match the verified test server.\n"); exit(2);
}
function expect(bool $condition,string $message): void { if (!$condition) { throw new RuntimeException($message); } }
function entries(string $name): array {
    global $root;
    return json_decode((string)file_get_contents($root.'/database/'.$name),true,512,JSON_THROW_ON_ERROR);
}
function target_rows(array $items): array {
    global $pdo;
    $select=$pdo->prepare('SELECT id,body FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?');
    $result=[];
    foreach($items as $item) {
        $select->execute([$item['category'],$item['title'],$item['published_on']]); $rows=$select->fetchAll();
        expect(count($rows)===1,'A target post is missing or duplicated before the test: '.$item['title']);
        $result[]=['id'=>(int)$rows[0]['id'],'body'=>$rows[0]['body']];
    }
    return $result;
}
function set_body(int $id,string $body): void { global $pdo; $s=$pdo->prepare('UPDATE public_posts SET body=? WHERE id=?'); $s->execute([$body,$id]); }
function get_body(int $id): string { global $pdo; $s=$pdo->prepare('SELECT body FROM public_posts WHERE id=?'); $s->execute([$id]); $body=$s->fetchColumn(); expect(is_string($body),'Target disappeared'); return $body; }
function run_sync(string $script,bool $apply,int $expectedExit): array {
    global $root;
    $args=[PHP_BINARY,$root.'/scripts/'.$script]; if($apply) $args[]='--apply';
    $p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
    expect(is_resource($p),'Cannot start sync'); fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[2]);
    $exit=proc_close($p); expect($exit===$expectedExit,'Unexpected sync exit '.$exit.'; stderr: '.$err);
    $result=json_decode($out,true,512,JSON_THROW_ON_ERROR); expect(is_array($result),'Invalid sync result'); return $result;
}
function duplicate(int $id): int {
    global $pdo;
    $s=$pdo->prepare('INSERT INTO public_posts(category,title,body,published_on,closes_on) SELECT category,title,body,published_on,closes_on FROM public_posts WHERE id=?');
    $s->execute([$id]); expect($s->rowCount()===1,'Duplicate creation failed'); return (int)$pdo->lastInsertId();
}
function remove_duplicate(int $id): void { global $pdo; $s=$pdo->prepare('DELETE FROM public_posts WHERE id=?'); $s->execute([$id]); }
$specific=entries('public-post-specific-copy-2026-10-29.json');
$management=entries('management-disclosure-update-2026.json');
expect(count($specific)===60 && count($management)===12,'Unexpected manifest size');
$specificRows=target_rows($specific); $managementRows=target_rows($management); $allRows=array_merge($specificRows,$managementRows);
$duplicates=[];
try {
    foreach($specificRows as $i=>$row) set_body($row['id'],$specific[$i]['accepted_old'][0]);
    $preview=run_sync('sync-post-specific-copy.php',false,0);
    expect($preview['counts']['update']===60,'Specific preview should show 60 updates');
    foreach($specificRows as $i=>$row) expect(get_body($row['id'])===$specific[$i]['accepted_old'][0],'Preview changed a post');
    $result=run_sync('sync-post-specific-copy.php',true,0);
    expect($result['counts']['update']===60,'Specific apply count');
    foreach($specificRows as $i=>$row) expect(get_body($row['id'])===$specific[$i]['new'],'Specific apply content');
    $again=run_sync('sync-post-specific-copy.php',true,0);
    expect($again['counts']['unchanged']===60 && $again['counts']['update']===0,'Specific reapply must be idempotent');
    set_body($specificRows[0]['id'],'TEST: editor changed this body');
    set_body($specificRows[1]['id'],$specific[1]['accepted_old'][0]);
    $conflict=run_sync('sync-post-specific-copy.php',true,3);
    expect($conflict['counts']['conflict']>=1,'Edited post should conflict');
    expect(get_body($specificRows[0]['id'])==='TEST: editor changed this body','Edited post overwritten');
    expect(get_body($specificRows[1]['id'])===$specific[1]['accepted_old'][0],'Batch did not roll back');
    set_body($specificRows[0]['id'],$specific[0]['new']);
    $duplicateId=duplicate($specificRows[0]['id']); $duplicates[]=$duplicateId;
    $conflict=run_sync('sync-post-specific-copy.php',true,3);
    expect($conflict['counts']['conflict']>=1,'Duplicate should conflict');
    expect(get_body($specificRows[1]['id'])===$specific[1]['accepted_old'][0],'Duplicate did not roll back batch');
    expect(get_body($duplicateId)===$specific[0]['new'],'Duplicate body modified');
    remove_duplicate($duplicateId); $duplicates=[];
    foreach($managementRows as $i=>$row) set_body($row['id'],$management[$i]['old']);
    $preview=run_sync('sync-management-disclosure-2026.php',false,0);
    expect($preview['counts']['update']===12,'Management preview should show 12 updates');
    foreach($managementRows as $i=>$row) expect(get_body($row['id'])===$management[$i]['old'],'Management preview changed a post');
    $result=run_sync('sync-management-disclosure-2026.php',true,0);
    expect($result['counts']['update']===12,'Management apply count');
    foreach($managementRows as $i=>$row) expect(get_body($row['id'])===$management[$i]['new'],'Management apply content');
    $again=run_sync('sync-management-disclosure-2026.php',true,0);
    expect($again['counts']['already_current']===12 && $again['counts']['update']===0,'Management reapply must be idempotent');
    set_body($managementRows[0]['id'],'TEST: editor changed this management body');
    set_body($managementRows[1]['id'],$management[1]['old']);
    $preserved=run_sync('sync-management-disclosure-2026.php',true,0);
    expect($preserved['counts']['preserved_edited']>=1 && get_body($managementRows[0]['id'])==='TEST: editor changed this management body','Management edited post overwritten');
    expect(get_body($managementRows[1]['id'])===$management[1]['new'],'Management unedited post not updated');
    $duplicateId=duplicate($managementRows[2]['id']); $duplicates[]=$duplicateId;
    set_body($managementRows[3]['id'],$management[3]['old']);
    $preserved=run_sync('sync-management-disclosure-2026.php',true,0);
    expect($preserved['counts']['missing_or_ambiguous']>=1,'Management duplicate not recognized');
    expect(get_body($managementRows[2]['id'])===$management[2]['new'] && get_body($duplicateId)===$management[2]['new'],'Management duplicate modified');
    expect(get_body($managementRows[3]['id'])===$management[3]['new'],'Management nonconflicting post not updated');
    echo "PASS: 60 specific and 12 management posts: preview, apply, reapply, edited and duplicate preservation; specific batch rollback.\n";
} finally {
    foreach($duplicates as $id) remove_duplicate($id);
    foreach($allRows as $row) set_body($row['id'],$row['body']);
    foreach($allRows as $row) expect(get_body($row['id'])===$row['body'],'Fixture cleanup failed');
    echo "Original test-clone post bodies restored; dispose of the entire test environment.\n";
}
