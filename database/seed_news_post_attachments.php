<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';

// The manifest describes only the original files; it never updates a post or overwrites a file.
// A per-file marker prevents re-adding an attachment intentionally removed after import.
$manifestPath = APP_ROOT.'/database/news-post-attachments.json';
$manifest = json_decode((string)file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($manifest)) { throw new RuntimeException('Invalid attachment manifest'); }
$sourceDir = realpath(APP_ROOT.'/database/seed-assets/post-attachments');
if ($sourceDir === false) { throw new RuntimeException('Missing public post seed files'); }
$destination = APP_ROOT.'/storage/public-post-files';
if (!is_dir($destination) && !mkdir($destination, 0770, true) && !is_dir($destination)) {
    throw new RuntimeException('Unable to create public post file storage');
}
$pdo = db();
if ((int)query('SELECT GET_LOCK(?, 30)', ['airport-post-file-import'])->fetchColumn() !== 1) {
    throw new RuntimeException('Could not obtain attachment import lock');
}
$imported = 0; $skipped = 0; $unmatched = 0; $modified = 0;
try {
    foreach ($manifest as $entry) {
        if (!is_array($entry) || !is_string($entry['category'] ?? null) || !is_string($entry['title'] ?? null)
            || !is_string($entry['published_on'] ?? null) || !is_array($entry['files'] ?? null)) {
            throw new RuntimeException('Invalid post attachment record');
        }
        $posts = query('SELECT id,body FROM public_posts WHERE BINARY category=BINARY ? AND BINARY title=BINARY ? AND published_on=?',
            [$entry['category'], $entry['title'], $entry['published_on']])->fetchAll();
        // Never guess when a post has been edited, deleted, or duplicated.
        if (count($posts) !== 1) { $unmatched++; continue; }
        // Attach only to explicitly reviewed versions of the exact source body.
        // Alternate hashes accommodate reviewed edits while preserving all other edits.
        if (array_key_exists('alternate_body_sha256', $entry) && !array_key_exists('body_sha256', $entry)) {
            throw new RuntimeException('Alternate hashes require a primary attachment body hash');
        }
        if (array_key_exists('body_sha256', $entry)) {
            if (!is_string($entry['body_sha256']) || !preg_match('/^[a-f0-9]{64}$/D', $entry['body_sha256'])) { throw new RuntimeException('Invalid attachment body hash'); }
            $acceptedHashes = [$entry['body_sha256']];
            if (array_key_exists('alternate_body_sha256', $entry)) {
                $alternates = $entry['alternate_body_sha256'];
                if (!is_array($alternates) || !array_is_list($alternates) || count($alternates) < 1 || count($alternates) > 10) { throw new RuntimeException('Invalid alternate attachment body hashes'); }
                foreach ($alternates as $alternate) {
                    if (!is_string($alternate) || !preg_match('/^[a-f0-9]{64}$/D', $alternate)) { throw new RuntimeException('Invalid alternate attachment body hash'); }
                    $acceptedHashes[] = $alternate;
                }
            }
            $currentHash = hash('sha256', $posts[0]['body']);
            $matches = false;
            foreach ($acceptedHashes as $acceptedHash) { $matches = $matches || hash_equals($acceptedHash, $currentHash); }
            if (!$matches) { $modified++; continue; }
        }
        foreach ($entry['files'] as $item) {
            if (!is_array($item) || !is_string($item['path'] ?? null) || !is_string($item['label'] ?? null)
                || !preg_match('~^/files/post-attachments/([A-Za-z0-9][A-Za-z0-9._-]{0,150}\.(pdf|docx))$~D', $item['path'], $m)
                || $item['label'] === '' || strlen($item['label']) > 255 || str_contains($item['label'], "\n") || str_contains($item['label'], "\r")) {
                throw new RuntimeException('Invalid post attachment file record');
            }
            $key = hash('sha256', $entry['category']."\0".$entry['title']."\0".$entry['published_on']."\0".$item['path']);
            if (query('SELECT 1 FROM public_post_file_seed_markers WHERE seed_key=?', [$key])->fetchColumn()) { $skipped++; continue; }
            $source = realpath($sourceDir.'/'.$m[1]);
            if ($source === false || dirname($source) !== $sourceDir || !is_file($source)) {
                throw new RuntimeException('Missing post attachment seed: '.$m[1]);
            }
            $extension = $m[2];
            $mime = $extension === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            $stored = 'seed-post-'.$key.'.'.$extension;
            $target = $destination.'/'.$stored;
            $created = false;
            if (file_exists($target) || is_link($target)) {
                if (is_link($target) || !is_file($target) || !hash_equals(hash_file('sha256', $source), hash_file('sha256', $target))) {
                    throw new RuntimeException('Seed destination already exists with different content: '.$stored);
                }
            } else {
                if (!copy($source, $target)) { throw new RuntimeException('Unable to copy post attachment'); }
                $created = true;
            }
            $pdo->beginTransaction();
            try {
                query('INSERT INTO public_post_files(post_id,original_filename,stored_filename,mime_type,file_size) VALUES(?,?,?,?,?)',
                    [(int)$posts[0]['id'], $item['label'], $stored, $mime, filesize($target)]);
                query('INSERT INTO public_post_file_seed_markers(seed_key) VALUES(?)', [$key]);
                $pdo->commit(); $imported++;
            } catch (Throwable $e) {
                $pdo->rollBack();
                if ($created) { @unlink($target); }
                throw $e;
            }
        }
    }
} finally {
    query('SELECT RELEASE_LOCK(?)', ['airport-post-file-import']);
}
echo "News post files: {$imported} imported, {$skipped} already applied, {$unmatched} unmatched or ambiguous posts, {$modified} edited posts preserved.\n";
