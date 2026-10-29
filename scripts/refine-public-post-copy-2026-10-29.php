<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
$marker='public-post-copy-refinement-2026-10-29';
if(query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',[$marker])->fetchColumn()) { echo "Public post copy refinement already applied.\n"; exit; }
$updates=json_decode(file_get_contents(APP_ROOT.'/database/public-post-copy-refinement-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
$changed=0; db()->beginTransaction();
try {
    foreach($updates as $update) {
        // Only untouched, exact seed bodies are eligible; preserve edited or deleted records.
        $changed+=query('UPDATE public_posts SET body=? WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=? AND BINARY body=BINARY ?',[$update['new'],$update['category'],$update['title'],$update['published_on'],$update['old']])->rowCount();
    }
    query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
    db()->commit();
} catch(Throwable $e) { db()->rollBack(); throw $e; }
echo "Public post copy refined: {$changed} unchanged seed entries updated.\n";
