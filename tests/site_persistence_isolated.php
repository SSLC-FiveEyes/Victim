<?php
declare(strict_types=1);
/* DESTRUCTIVE TEST: changes/deletes records and temporarily edits source files.
 * Only run in a freshly created disposable database AND disposable application
 * container/storage. The confirmation flag and env var cannot prove isolation;
 * the operator must independently inspect all container mounts and DB volumes.
 * Usage: docker compose ... exec -T -e AIRPORT_TEST_DISPOSABLE=1 web \
 *   php -- --confirm-isolated-test-db < tests/site_persistence_isolated.php
 */
if (PHP_SAPI !== 'cli' || !in_array('--confirm-isolated-test-db', $argv ?? [], true)
    || getenv('AIRPORT_TEST_DISPOSABLE') !== '1') {
    fwrite(STDERR, "Refusing: isolated disposable DB/container/storage confirmation required.\n"); exit(2);
}
require_once '/var/www/airport/app/bootstrap.php';
require_once APP_ROOT.'/app/site-guides.php';
function check(bool $condition, string $message): void { if (!$condition) { throw new RuntimeException($message); } }
function run_cli(string $script, array $args = []): array {
    $command = array_merge([PHP_BINARY, APP_ROOT.'/'.$script], $args);
    $proc = proc_open($command, [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes, APP_ROOT);
    if (!is_resource($proc)) { throw new RuntimeException('Cannot start CLI'); }
    fclose($pipes[0]); $out=stream_get_contents($pipes[1]); fclose($pipes[1]);
    $err=stream_get_contents($pipes[2]); fclose($pipes[2]); $code=proc_close($proc);
    return [$code,$out,$err];
}
function sync_result(array $args, int $expected): array {
    [$code,$out,$err] = run_cli('scripts/sync-site-guides.php',$args);
    check($code === $expected, 'Guide sync exit '.$code.': '.$err.' '.$out);
    return json_decode($out,true,512,JSON_THROW_ON_ERROR);
}
function snapshot(): array { return query('SELECT topic_key,content_json,source_hash,is_enabled FROM site_guides ORDER BY topic_key')->fetchAll(); }
function mutate_guide(string $key, string $suffix): void {
    $row=query('SELECT content_json FROM site_guides WHERE topic_key=?',[$key])->fetch();
    $value=json_decode($row['content_json'],true,512,JSON_THROW_ON_ERROR);
    $value['lead'].=$suffix;
    query('UPDATE site_guides SET content_json=? WHERE topic_key=?',[guide_canonical_json($value),$key]);
}
$originals=[];
try {
    // Start from an empty guide table only inside this disposable test database.
    query('DELETE FROM site_guides');
    $sources=site_guide_sources(); $keys=array_keys($sources); check(count($keys)>=2,'Insufficient source guides');
    $preview=sync_result([],0); check($preview['mode']==='preview' && $preview['counts']['insert']===count($sources),'Preview mismatch');
    check((int)query('SELECT COUNT(*) FROM site_guides')->fetchColumn() === 0, 'Preview wrote data');
    $apply=sync_result(['--apply'],0); check($apply['status']==='applied' && $apply['counts']['insert']===count($sources),'Initial apply mismatch');
    $baseline=snapshot(); $again=sync_result(['--apply'],0);
    check($again['counts']['unchanged']===count($sources) && snapshot()===$baseline,'Repeat apply modified rows');

    // An operator edit alone must survive a repeat of the unchanged source.
    $edited=$keys[1]; mutate_guide($edited,' [test operator edit]'); $before=snapshot();
    $again=sync_result(['--apply'],0);
    check($again['counts']['preserved_edited']>=1 && snapshot()===$before,'Operator edit not preserved');

    // Change source for an unedited earlier guide and the edited guide in this
    // disposable app copy. The entire apply must roll back when the latter conflicts.
    $effectiveFiles=[];
    foreach (['enrichment-hac.json','enrichment-disclosure-esg.json','enrichment-services.json','detail-disclosure-policy.json','detail-open-data.json','detail-project-years.json'] as $name) {
        $path=APP_ROOT.'/database/'.$name; if (!is_file($path)) { continue; }
        $values=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        foreach ([$keys[0],$edited] as $key) { if (array_key_exists($key,$values)) { $effectiveFiles[$key]=$path; } }
    }
    check(count($effectiveFiles)===2,'Could not identify guide source files');
    foreach (array_unique(array_values($effectiveFiles)) as $path) { $originals[$path]=(string)file_get_contents($path); }
    foreach (array_unique(array_values($effectiveFiles)) as $path) {
        $values=json_decode($originals[$path],true,512,JSON_THROW_ON_ERROR);
        foreach ([$keys[0],$edited] as $key) { if ($effectiveFiles[$key]===$path) { $values[$key]['lead'].=' [test source change]'; } }
        check(file_put_contents($path,json_encode($values,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR))!==false,'Unable to change test source');
    }
    $before=snapshot(); $preview=sync_result([],3);
    check($preview['counts']['conflict']>=1 && $preview['counts']['update']>=1,'Conflict preview missing expected changes');
    $conflict=sync_result(['--apply'],3);
    check($conflict['status']==='conflict' && snapshot()===$before,'Conflict failed to roll back all updates');
    foreach ($originals as $path=>$bytes) { file_put_contents($path,$bytes); } $originals=[];

    $initial=(int)query('SELECT COUNT(*) FROM public_post_files')->fetchColumn();
    $manifest=json_decode((string)file_get_contents(APP_ROOT.'/database/post-attachments.json'),true,512,JSON_THROW_ON_ERROR);
    $expectedFiles=array_sum(array_map(static fn($entry)=>count($entry['files']),$manifest));
    check($initial===$expectedFiles, 'Expected all seeded attachments in the isolated fresh DB');
    [$code,$out,$err]=run_cli('database/seed_post_attachments.php');
    check($code===0 && (int)query('SELECT COUNT(*) FROM public_post_files')->fetchColumn()===$initial, 'Repeated attachment seed changed count: '.$err.$out);
    $file=query('SELECT id,post_id FROM public_post_files ORDER BY id LIMIT 1')->fetch();
    $other=query('SELECT id,post_id FROM public_post_files WHERE post_id<>? ORDER BY id LIMIT 1',[$file['post_id']])->fetch();
    check((bool)$file && (bool)$other,'Insufficient separate post attachments');
    query('DELETE FROM public_post_files WHERE id=?',[(int)$file['id']]);
    $title=query('SELECT title FROM public_posts WHERE id=?',[(int)$other['post_id']])->fetchColumn();
    query('UPDATE public_posts SET title=? WHERE id=?',[$title.' [test renamed]',(int)$other['post_id']]);
    [$code,$out,$err]=run_cli('database/seed_post_attachments.php');
    check($code===0,'Repeat seed failed: '.$err.$out);
    check(!(bool)query('SELECT 1 FROM public_post_files WHERE id=?',[(int)$file['id']])->fetchColumn(),'Deleted attachment resurrected');
    check((int)query('SELECT post_id FROM public_post_files WHERE id=?',[(int)$other['id']])->fetchColumn()===(int)$other['post_id'],'Renamed post lost relation');
    check((int)query('SELECT COUNT(*) FROM public_post_files')->fetchColumn()===$initial-1,'Unexpected post attachment count');
    echo "PASS: preview/apply/repeat, edited guide, conflict rollback, attachment repeat/deletion/post rename.\n";
    echo "Disposable database remains modified; destroy the entire test environment and storage.\n";
} finally {
    foreach ($originals as $path=>$bytes) { file_put_contents($path,$bytes); }
}
