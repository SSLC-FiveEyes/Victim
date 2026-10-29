<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/config/database.php';
require_once dirname(__DIR__).'/app/reservation-copy.php';
$options=getopt('', ['apply','backup-sha256:','backup-reference:']);
$apply=isset($options['apply']);
$hash=(string)($options['backup-sha256']??''); $reference=(string)($options['backup-reference']??'');
if ($apply && (!preg_match('/\A[a-f0-9]{64}\z/',$hash) || $reference==='')) {
    fwrite(STDERR,"Apply requires a verified database backup receipt: --backup-sha256=<sha256> --backup-reference=<path>\n"); exit(2);
}
$pdo=db(); $entries=reservation_copy_entries(); $plan=[]; $skipped=[];
try {
    if ($apply) { $pdo->beginTransaction(); }
    $rows=$pdo->query('SELECT id,kind,title,location,summary,description,price,capacity FROM service_offers ORDER BY id'.($apply?' FOR UPDATE':''))->fetchAll();
    foreach ($rows as $row) {
        $match=null; $already=false;
        foreach ($entries as $entry) {
            if (reservation_copy_matches($row,$entry['before'])) { $match=$entry['after']; break; }
            if (reservation_copy_matches($row,$entry['after'])) { $already=true; }
        }
        if ($match) { $plan[]=['id'=>(int)$row['id'],'title'=>$row['title'],'action'=>'update'];
            if ($apply) {
                $stmt=$pdo->prepare('UPDATE service_offers SET location=?,summary=?,description=? WHERE id=?');
                $stmt->execute([$match['location'],$match['summary'],$match['description'],$row['id']]);
            }
        } elseif ($already) { $plan[]=['id'=>(int)$row['id'],'title'=>$row['title'],'action'=>'unchanged']; }
        else { $skipped[]=['id'=>(int)$row['id'],'title'=>$row['title'],'reason'=>'No exact recorded source match; preserved']; }
    }
    if ($apply) { $pdo->commit(); }
    echo json_encode(['mode'=>$apply?'apply':'dry-run','updated'=>count(array_filter($plan,fn($x)=>$x['action']==='update')),'unchanged'=>count(array_filter($plan,fn($x)=>$x['action']==='unchanged')),'skipped'=>$skipped,'backup_reference'=>$apply?$reference:null,'backup_sha256'=>$apply?$hash:null],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
} catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } fwrite(STDERR,"Reservation copy update rolled back: ".$ex->getMessage().PHP_EOL); exit(1); }
