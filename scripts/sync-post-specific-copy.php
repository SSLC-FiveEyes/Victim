<?php
declare(strict_types=1);
/** Preview by default. --apply updates only exact unedited seed text in one transaction. */
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$options=getopt('', ['apply']); $apply=isset($options['apply']);
$entries=json_decode(file_get_contents(APP_ROOT.'/database/public-post-specific-copy-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
$summary=['update'=>0,'unchanged'=>0,'missing'=>0,'conflict'=>0]; $conflicts=[];
$pdo=db();
try {
    if ($apply) { $pdo->beginTransaction(); }
    foreach($entries as $entry) {
        $stmt=$pdo->prepare('SELECT id,body FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?'.($apply?' FOR UPDATE':''));
        $stmt->execute([$entry['category'],$entry['title'],$entry['published_on']]);
        $rows=$stmt->fetchAll();
        if (!$rows) { $summary['missing']++; continue; }
        if (count($rows)!==1) { $summary['conflict']++; $conflicts[]=$entry['title'].' (중복)'; continue; }
        $row=$rows[0];
        if ($row['body']===$entry['new']) { $summary['unchanged']++; continue; }
        if (!in_array($row['body'],$entry['accepted_old'],true)) {
            $summary['conflict']++; $conflicts[]=$entry['title'].' (본문 변경)'; continue;
        }
        $summary['update']++;
        if ($apply) {
            $update=$pdo->prepare('UPDATE public_posts SET body=? WHERE id=? AND BINARY body=BINARY ?');
            $update->execute([$entry['new'],$row['id'],$row['body']]);
            if ($update->rowCount()!==1) { throw new RuntimeException('Concurrent change: '.$entry['title']); }
        }
    }
    if ($apply && $conflicts) { $pdo->rollBack(); }
    elseif ($apply) { $pdo->commit(); }
    echo json_encode(['mode'=>$apply?'apply':'preview','status'=>$conflicts?'conflict':($apply?'applied':'ready'),
        'counts'=>$summary,'conflicts'=>$conflicts,'note'=>'변경되거나 삭제된 게시물은 덮어쓰거나 재생성하지 않습니다.'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT).PHP_EOL;
    if ($conflicts) { exit(3); }
} catch (Throwable $error) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    throw $error;
}
