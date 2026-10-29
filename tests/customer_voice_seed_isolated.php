<?php
declare(strict_types=1);
/* Destructive: use only a separately verified disposable DB/container/storage. */
if(PHP_SAPI!=='cli' || !in_array('--confirm-isolated-test-db',$argv??[],true) || getenv('AIRPORT_TEST_DISPOSABLE')!=='1') {fwrite(STDERR,"Refusing: disposable environment confirmation required.\n");exit(2);}
require '/var/www/airport/app/bootstrap.php';
function voice_test(bool $ok,string $reason):void {if(!$ok)throw new RuntimeException($reason);}
function voice_run():array {
 $p=proc_open([PHP_BINARY,APP_ROOT.'/database/seed_customer_voice.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,APP_ROOT);
 if(!is_resource($p))throw new RuntimeException('Seed could not run');
 fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);return [proc_close($p),$out,$err];
}
[$code,$out,$err]=voice_run();voice_test($code===0,'Initial import: '.$err.$out);
$ownerId=(int)query('SELECT owner_user_id FROM customer_voice_seed_owners WHERE seed_key=?',['customer-voice-owner-v1'])->fetchColumn();
$owner=query('SELECT * FROM users WHERE id=?',[$ownerId])->fetch();
voice_test($owner && $owner['username']==='system_voice_seed_disabled' && $owner['role']==='VISITOR' && $owner['account_status']==='DISABLED' && $owner['department_id']===null && $owner['company_id']===null,'Dedicated disabled account missing');
voice_test(!password_verify('LabDemo!2026',$owner['password_hash']) && !query('SELECT 1 FROM granted_permissions WHERE user_id=?',[$ownerId])->fetchColumn(),'Seed account unexpectedly usable');
$markers=query('SELECT * FROM customer_voice_seed_records ORDER BY seed_key')->fetchAll();voice_test(count($markers)===4,'Expected four seed markers');
foreach($markers as $m) { $ticket=query('SELECT user_id,is_public,status FROM customer_tickets WHERE id=?',[$m['ticket_id']])->fetch();voice_test((int)$m['owner_user_id']===$ownerId && $ticket && (int)$ticket['user_id']===$ownerId && (int)$ticket['is_public']===1 && $ticket['status']==='ANSWERED','Wrong owner or missing public ticket'); }
[$code,$out,$err]=voice_run();voice_test($code===0 && str_contains($out,'0 imported') && str_contains($out,'4 already applied'),'Repeat duplicated examples');
$editId=(int)$markers[0]['ticket_id'];$deletedId=(int)$markers[1]['ticket_id'];
query('UPDATE customer_tickets SET title=?,body=?,is_public=0 WHERE id=?',['운영자가 변경한 제목','운영자가 변경한 본문',$editId]);
query('DELETE FROM customer_tickets WHERE id=?',[$deletedId]);
[$code,$out,$err]=voice_run();voice_test($code===0,'Repeat after edit failed');
$edited=query('SELECT title,body,is_public FROM customer_tickets WHERE id=?',[$editId])->fetch();
voice_test($edited && $edited['body']==='운영자가 변경한 본문' && (int)$edited['is_public']===0,'Edit or private state was overwritten');
voice_test(!query('SELECT 1 FROM customer_tickets WHERE id=?',[$deletedId])->fetchColumn(),'Deleted ticket was recreated');
query("UPDATE users SET account_status='ACTIVE' WHERE id=?",[$ownerId]);
[$code,$out,$err]=voice_run();voice_test($code!==0,'Active seed owner was not rejected');
query("UPDATE users SET account_status='DISABLED' WHERE id=?",[$ownerId]);
// Simulate an unrelated owner with the same username. No marker is allowed to claim it.
query('DELETE FROM customer_tickets WHERE user_id=?',[$ownerId]);
query('DELETE FROM customer_voice_seed_records');query('DELETE FROM customer_voice_seed_owners');query('DELETE FROM users WHERE id=?',[$ownerId]);
query("INSERT INTO users(username,password_hash,full_name,role,account_status) VALUES(?,?,?,'VISITOR','ACTIVE')",['system_voice_seed_disabled',password_hash('collision-only',PASSWORD_DEFAULT),'다른 계정']);
$foreignId=(int)db()->lastInsertId();[$code,$out,$err]=voice_run();
$foreign=query('SELECT full_name,account_status FROM users WHERE id=?',[$foreignId])->fetch();
voice_test($code===0 && str_contains($out,'collision') && $foreign['full_name']==='다른 계정' && $foreign['account_status']==='ACTIVE','Existing account was modified');
voice_test(!query('SELECT 1 FROM customer_voice_seed_owners')->fetchColumn() && !query('SELECT 1 FROM customer_tickets WHERE user_id=?',[$foreignId])->fetchColumn(),'Unrelated account was claimed');
echo "PASS: disabled seed owner, repeated import, edits, privacy, deletion and account collision preserved.\n";
