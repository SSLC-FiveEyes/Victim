<?php
declare(strict_types=1);
/**
 * Explicit guide synchronization. Default is read-only preview; --apply applies
 * changes in one transaction. Existing changed/unmanaged rows are never overwritten.
 * Take a DB backup before applying to an established environment.
 */
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once APP_ROOT.'/app/site-guides.php';
$options=getopt('', ['apply']);
$apply=isset($options['apply']);
$pdo=db();
$sources=site_guide_sources();
$summary=['insert'=>0,'update'=>0,'unchanged'=>0,'preserved_edited'=>0,'unmanaged'=>0,'conflict'=>0];
$conflicts=[];
try {
    if ($apply) { $pdo->beginTransaction(); }
    foreach ($sources as $key=>$source) {
        if (!is_string($key) || !preg_match('/^[a-z0-9][a-z0-9-]{0,99}$/D',$key)
            || !is_array($source) || !isset($source['lead'],$source['sections'])
            || !is_string($source['lead']) || !is_array($source['sections'])) {
            throw new UnexpectedValueException('Invalid source guide: '.$key);
        }
        $s=$pdo->prepare('SELECT content_json,source_hash FROM site_guides WHERE topic_key=?'.($apply?' FOR UPDATE':''));
        $s->execute([$key]); $existing=$s->fetch();
        $newHash=guide_source_hash($source);
        if (!$existing) {
            $summary['insert']++;
            if ($apply) {
                $s=$pdo->prepare('INSERT INTO site_guides(topic_key,content_json,source_hash) VALUES(?,?,?)');
                $s->execute([$key,guide_canonical_json($source),$newHash]);
            }
            continue;
        }
        $current=json_decode($existing['content_json'],true,512,JSON_THROW_ON_ERROR);
        if (!is_array($current)) { throw new UnexpectedValueException('Invalid existing guide: '.$key); }
        $currentHash=guide_source_hash($current);
        $previousHash=$existing['source_hash'];
        if ($previousHash === null || !preg_match('/^[a-f0-9]{64}$/D',$previousHash)) {
            $summary['unmanaged']++; continue;
        }
        if (hash_equals($previousHash,$newHash)) {
            $summary[hash_equals($currentHash,$previousHash)?'unchanged':'preserved_edited']++;
            continue;
        }
        if (!hash_equals($currentHash,$previousHash) && !hash_equals($currentHash,$newHash)) {
            $summary['conflict']++; $conflicts[]=$key; continue;
        }
        $summary['update']++;
        if ($apply) {
            $s=$pdo->prepare('UPDATE site_guides SET content_json=?,source_hash=? WHERE topic_key=?');
            $s->execute([guide_canonical_json($source),$newHash,$key]);
        }
    }
    // Do not partially apply a batch if any user-edited guide conflicts.
    if ($apply && $conflicts) { $pdo->rollBack(); }
    elseif ($apply) { $pdo->commit(); }
    echo json_encode(['mode'=>$apply?'apply':'preview','status'=>$conflicts?'conflict':($apply?'applied':'ready'),
        'counts'=>$summary,'conflicting_topics'=>$conflicts,'note'=>'Disabled guides and rows absent from the source are preserved.'],JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT).PHP_EOL;
    if ($conflicts) { exit(3); }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    throw $error;
}
