<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

/**
 * Seed authored public news posts without overwriting existing content.
 * A durable marker survives deletion or later editing by an administrator.
 * The marker table is independent of post rows and shared with other seeders;
 * our namespaced keys cannot collide with their keys.
 */
$path=__DIR__.'/news-posts-2026.json';
$items=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
if (!is_array($items) || !array_is_list($items)) { throw new RuntimeException('Invalid news post manifest'); }
$pdo=db();
if ((int)query('SELECT GET_LOCK(?,30)',['airport-news-post-seed'])->fetchColumn()!==1) {
    throw new RuntimeException('Unable to obtain news post import lock');
}
$imported=0; $skipped=0; $ambiguous=0;
try {
    foreach ($items as $item) {
        if (!is_array($item) || !is_string($item['seed_key']??null)
            || !preg_match('/^news-editorial-2026-[0-9]{2}$/D',$item['seed_key'])
            || !in_array($item['category']??null,['보도자료','안전알리미'],true)
            || !is_string($item['title']??null) || trim($item['title'])==='' || mb_strlen($item['title'])>200
            || !is_string($item['body']??null) || trim($item['body'])===''
            || !is_string($item['published_on']??null) || !preg_match('/^2026-10-(?:[0-2][0-9]|3[01])$/D',$item['published_on'])
            || ($item['closes_on']??null)!==null) {
            throw new RuntimeException('Invalid news post record');
        }
        $marker='news-post-v1-'.$item['seed_key'];
        try {
            $pdo->beginTransaction();
            if (query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=? FOR UPDATE',[$marker])->fetchColumn()) {
                $pdo->commit(); $skipped++; continue;
            }
            // Avoid claiming or replacing independently managed content even if a title matches.
            if (query('SELECT 1 FROM public_posts WHERE BINARY title=BINARY ? LIMIT 1 FOR UPDATE',[$item['title']])->fetchColumn()) {
                $pdo->commit(); $ambiguous++; continue;
            }
            query('INSERT INTO public_posts(category,title,body,published_on,closes_on) VALUES(?,?,?,?,NULL)',
                [$item['category'],$item['title'],$item['body'],$item['published_on']]);
            query('INSERT INTO public_content_seed_markers(seed_key) VALUES(?)',[$marker]);
            $pdo->commit(); $imported++;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $error;
        }
    }
} finally { query('SELECT RELEASE_LOCK(?)',['airport-news-post-seed']); }
echo "News posts: {$imported} imported, {$skipped} already applied, {$ambiguous} title collisions preserved.\n";
