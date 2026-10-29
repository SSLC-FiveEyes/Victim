<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once (getenv('AIRPORT_APP_ROOT') ?: dirname(__DIR__)).'/app/bootstrap.php';
$manifest=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
if(($manifest['suite']??'')!=='member-basics-http-v1' || !preg_match('/\A[a-f0-9]{12}\z/',$manifest['run_id']??'')) { throw new RuntimeException('Exact member fixture manifest required'); }
$mode=$argv[1]??'--inspect';
function member_fingerprints(string $table,string $idField): array {
    return array_map(static fn($r)=>['id'=>(int)$r[$idField],'fingerprint'=>hash('sha256',json_encode($r,JSON_THROW_ON_ERROR))],query('SELECT * FROM '.$table.' ORDER BY '.$idField)->fetchAll());
}
function member_counts(): array {
    $counts=[];
    foreach(['users','customer_tickets','reservations','parking_bookings','jobs','account_recovery_codes','account_recovery_questions'] as $table) { $counts[$table]=(int)query('SELECT COUNT(*) FROM '.$table)->fetchColumn(); }
    return $counts;
}
function member_preserved(array $baseline): bool {
    foreach(['users'=>'id','account_recovery_codes'=>'user_id','account_recovery_questions'=>'user_id'] as $table=>$key) {
        $current=array_column(member_fingerprints($table,$key),'fingerprint','id');
        foreach($baseline[$table]??[] as $r) { if(($current[$r['id']]??null)!==$r['fingerprint']) { return false; } }
    }
    return true;
}
if($mode==='--snapshot') {
    echo json_encode(['db_started_at'=>query('SELECT CURRENT_TIMESTAMP')->fetchColumn(),'users'=>member_fingerprints('users','id'),'account_recovery_codes'=>member_fingerprints('account_recovery_codes','user_id'),'account_recovery_questions'=>member_fingerprints('account_recovery_questions','user_id'),'counts'=>member_counts()],JSON_THROW_ON_ERROR).PHP_EOL; exit;
}
if(!isset($manifest['baseline']['db_started_at'],$manifest['baseline']['users'],$manifest['baseline']['account_recovery_codes'])) { throw new RuntimeException('Pre-test snapshot missing'); }
$baselineIds=array_column($manifest['baseline']['users'],'id'); $fixtures=[];
foreach($manifest['fixtures']??[] as $expected) {
    $name=(string)($expected['username']??'');
    if(!preg_match('/\Ambas_'.preg_quote($manifest['run_id'],'/').'_[ab]\z/',$name)) { throw new RuntimeException('Fixture username is outside this run'); }
    $u=query('SELECT * FROM users WHERE username=?',[$name])->fetch();
    if(!$u) { continue; }
    if(in_array((int)$u['id'],$baselineIds,true) || !in_array($u['full_name'],$expected['display_names']??[],true) || $u['created_at']<$manifest['baseline']['db_started_at'] || $u['role']!=='VISITOR' || $u['account_status']!=='ACTIVE' || $u['department_id']!==null || $u['company_id']!==null || (isset($expected['id']) && (int)$expected['id']!==(int)$u['id'])) {
        throw new RuntimeException('Refusing unmatched, pre-existing or privileged fixture');
    }
    $fixtures[(int)$u['id']]=$u;
}
if($mode==='--simulate-legacy-member') {
    foreach($fixtures as $u) {
        if(str_ends_with($u['username'],'_b')) { query('DELETE FROM account_recovery_questions WHERE user_id=?',[$u['id']]); }
    }
    echo json_encode(['baseline_preserved'=>member_preserved($manifest['baseline'])],JSON_THROW_ON_ERROR).PHP_EOL; exit;
}
if($mode==='--inspect') {
    $result=[];
    foreach($fixtures as $u) {
        $record=query('SELECT * FROM account_recovery_codes WHERE user_id=?',[$u['id']])->fetch();
        $question=query('SELECT * FROM account_recovery_questions WHERE user_id=?',[$u['id']])->fetch();
        $candidate=$manifest['password_candidate']??null;
        $code=$manifest['code_candidate']??null;
        $compact=is_string($code)?str_replace('-','',substr($code,4)):'';
        $result[]=['id'=>(int)$u['id'],'username'=>$u['username'],'full_name'=>$u['full_name'],'role'=>$u['role'],'department_id'=>$u['department_id'],'company_id'=>$u['company_id'],'account_status'=>$u['account_status'],'password_matches'=>is_string($candidate)&&password_verify($candidate,$u['password_hash']),'password_is_plaintext'=>is_string($candidate)&&hash_equals($candidate,$u['password_hash']),'question_exists'=>(bool)$question,'question_answer_hash_valid'=>$question && password_verify(hash('sha256','SyntheticAnswer'),$question['answer_hash']),'question_answer_plaintext'=>$question && $question['answer_hash']==='SyntheticAnswer','recovery_exists'=>(bool)$record,'recovery_used'=>$record&&$record['used_at']!==null,'recovery_code_matches'=>$record&&is_string($code)&&hash_equals($record['code_hash'],hash('sha256',$compact)),'recovery_code_is_plaintext'=>$record&&is_string($code)&&(hash_equals($record['code_hash'],$code)||hash_equals($record['code_hash'],$compact))];
    }
    echo json_encode(['users'=>$result,'baseline_preserved'=>member_preserved($manifest['baseline']),'counts'=>member_counts()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL; exit;
}
if($mode!=='--cleanup') { throw new RuntimeException('Unsupported member fixture operation'); }
$pdo=db(); $removedUsers=[]; $removedTickets=[]; $removedCodes=0; $pdo->beginTransaction();
try {
    foreach($fixtures as $id=>$u) {
        $locked=query('SELECT * FROM users WHERE id=? FOR UPDATE',[$id])->fetch();
        if(!$locked || $locked['username']!==$u['username'] || $locked['created_at']!==$u['created_at'] || $locked['full_name']!==$u['full_name'] || $locked['role']!=='VISITOR' || $locked['account_status']!=='ACTIVE' || $locked['department_id']!==null || $locked['company_id']!==null) { throw new RuntimeException('Fixture identity changed during cleanup'); }
        foreach([['jobs','created_by'],['job_assignments','assigned_by'],['documents','uploaded_by'],['approval_history','actor_id'],['granted_permissions','user_id'],['customer_tickets','answered_by'],['reservations','user_id'],['parking_bookings','user_id']] as [$table,$column]) {
            if(query('SELECT 1 FROM '.$table.' WHERE '.$column.'=? LIMIT 1',[$id])->fetchColumn()) { throw new RuntimeException('Unexpected related work; refusing cleanup'); }
        }
        $tickets=query('SELECT * FROM customer_tickets WHERE user_id=? FOR UPDATE',[$id])->fetchAll();
        foreach($tickets as $ticket) {
            $expected=null;
            foreach($manifest['tickets']??[] as $entry) {
                if($entry['username']===$u['username'] && $entry['title']===$ticket['title'] && $entry['body']===$ticket['body'] && $entry['category']===$ticket['category'] && (!isset($entry['id']) || (int)$entry['id']===(int)$ticket['id'])) { $expected=$entry; break; }
            }
            if(!$expected || $ticket['created_at']<$manifest['baseline']['db_started_at'] || $ticket['status']!=='RECEIVED' || $ticket['reply']!==null || $ticket['answered_by']!==null || $ticket['answered_at']!==null) { throw new RuntimeException('Unexpected or processed inquiry; refusing cleanup'); }
            query('DELETE FROM customer_tickets WHERE id=? AND user_id=?',[$ticket['id'],$id]); $removedTickets[]=(int)$ticket['id'];
        }
        $removedCodes+=query('DELETE FROM account_recovery_codes WHERE user_id=?',[$id])->rowCount();
        query('DELETE FROM recovery_question_attempts WHERE scope_hash=?',[hash('sha256','account:'.$u['username'])]);
        query("DELETE FROM users WHERE id=? AND username=? AND role='VISITOR'",[$id,$u['username']]); $removedUsers[]=$id;
    }
    if(!member_preserved($manifest['baseline'])) { throw new RuntimeException('Existing member state changed; cleanup rolled back'); }
    $pdo->commit();
} catch(Throwable $error) { if($pdo->inTransaction()) { $pdo->rollBack(); } throw $error; }
audit('member_basics_test_cleanup','success',['object_type'=>'user','reason'=>'exact_run_identity_and_inquiry_match','http_status'=>200]);
echo json_encode(['removed_user_ids'=>$removedUsers,'removed_ticket_ids'=>$removedTickets,'removed_recovery_rows'=>$removedCodes,'baseline_preserved'=>member_preserved($manifest['baseline']),'counts'=>member_counts(),'logs'=>'retained','auto_increment'=>'unchanged'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
