<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__).'/app/config/database.php';

// Explicit, one-time editorial reconciliation. Normal seeding never calls this script.
$options = getopt('', ['apply','backup-sha256:','backup-reference:','manifest:']);
$apply = isset($options['apply']);
$backupHash = (string)($options['backup-sha256'] ?? '');
$backupReference = (string)($options['backup-reference'] ?? '');
if ($apply && (!preg_match('/^[a-f0-9]{64}$/', $backupHash) || $backupReference === '')) {
    fwrite(STDERR, "Apply requires a verified external backup receipt: --backup-sha256=<sha256> --backup-reference=<path>\n");
    exit(2);
}
$manifestName=(string)($options['manifest']??'content-update-2026-10-28.json');
if(!in_array($manifestName,['content-update-2026-10-28.json','content-correction-2026-10-28.json'],true)) {
    fwrite(STDERR,"Unknown editorial manifest.\n"); exit(2);
}
$manifest = json_decode(file_get_contents(dirname(__DIR__).'/database/'.$manifestName), true, 512, JSON_THROW_ON_ERROR);
$fields = [
    'public_posts'=>['category','title','body','published_on','closes_on'],
    'service_offers'=>['kind','title','location','summary','description','price','capacity'],
];
function editorial_row_matches(array $actual, array $expected): bool {
    foreach ($expected as $key=>$value) {
        if (!array_key_exists($key,$actual)) { return false; }
        if ($value === null) { if ($actual[$key] !== null) { return false; } }
        elseif ((string)$actual[$key] !== (string)$value) { return false; }
    }
    return true;
}
$pdo = db();
$plan = []; $conflicts = [];
$counts = [];
foreach (['users','reservations','service_offers','public_posts','jobs'] as $table) {
    $counts[$table] = (int)$pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn();
}
try {
    if ($apply) { $pdo->beginTransaction(); }
    foreach ($manifest['operations'] as $operation) {
        $table = $operation['table'];
        if (!isset($fields[$table]) || array_diff(array_keys($operation['after']),$fields[$table])) {
            throw new RuntimeException('Invalid editorial manifest fields');
        }
        $titles = array_values(array_unique([$operation['match_title'],$operation['after']['title']]));
        $sql = 'SELECT id,'.implode(',',$fields[$table]).' FROM '.$table.' WHERE title IN ('.implode(',',array_fill(0,count($titles),'?')).') ORDER BY id'.($apply?' FOR UPDATE':'');
        $statement = $pdo->prepare($sql); $statement->execute($titles); $rows = $statement->fetchAll();
        if (count($rows) === 1 && editorial_row_matches($rows[0],$operation['after'])) {
            $plan[] = ['action'=>'unchanged','table'=>$table,'id'=>(int)$rows[0]['id'],'operation'=>$operation];
        } elseif (count($rows) === 1 && $operation['before'] !== null && editorial_row_matches($rows[0],$operation['before'])) {
            $plan[] = ['action'=>'update','table'=>$table,'id'=>(int)$rows[0]['id'],'operation'=>$operation];
        } elseif (!$rows && $operation['before'] === null) {
            $plan[] = ['action'=>'insert','table'=>$table,'operation'=>$operation];
        } else {
            $conflicts[] = ['table'=>$table,'title'=>$operation['match_title'],'matches'=>count($rows),'reason'=>'Current content differs from both the recorded original and the intended revision. No overwrite permitted.'];
        }
    }
    if ($conflicts) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        echo json_encode(['mode'=>$apply?'apply':'dry-run','status'=>'conflict','counts_before'=>$counts,'conflicts'=>$conflicts],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
        exit(3);
    }
    $summary = ['update'=>0,'insert'=>0,'unchanged'=>0];
    foreach ($plan as $item) {
        $summary[$item['action']]++;
        if (!$apply || $item['action']==='unchanged') { continue; }
        $values = $item['operation']['after']; $columns = array_keys($values);
        if ($item['action']==='update') {
            $s=$pdo->prepare('UPDATE '.$item['table'].' SET '.implode(',',array_map(fn($key)=>$key.'=?',$columns)).' WHERE id=?');
            $s->execute([...array_values($values),$item['id']]);
        } else {
            $s=$pdo->prepare('INSERT INTO '.$item['table'].'('.implode(',',$columns).') VALUES('.implode(',',array_fill(0,count($columns),'?')).')');
            $s->execute(array_values($values));
        }
    }
    // No users, reservations, facilities, companies, jobs, grants, or private documents are modified.
    $afterCounts=[];
    foreach (array_keys($counts) as $table) { $afterCounts[$table]=(int)$pdo->query('SELECT COUNT(*) FROM '.$table)->fetchColumn(); }
    foreach (['users','reservations','service_offers','jobs'] as $table) {
        if ($counts[$table] !== $afterCounts[$table]) { throw new RuntimeException('Preservation invariant failed: '.$table); }
    }
    if ($apply) { $pdo->commit(); }
    echo json_encode(['version'=>$manifest['version'],'mode'=>$apply?'apply':'dry-run','status'=>'ready','operations'=>$summary,'counts_before'=>$counts,'counts_after'=>$afterCounts,'external_backup_reference'=>$apply?$backupReference:null,'external_backup_sha256'=>$apply?$backupHash:null,'note'=>'Backup receipt was verified by the operator outside the web container; this script does not claim to read the external file.'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    fwrite(STDERR, 'Editorial update rolled back: '.$error->getMessage().PHP_EOL); exit(1);
}
