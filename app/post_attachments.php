<?php
declare(strict_types=1);

/** Resolve a public post file only inside its dedicated storage directory. */
function public_post_file_path(array $file): ?string
{
    $name = $file['stored_filename'] ?? null;
    $mime = $file['mime_type'] ?? null;
    if (!is_string($name) || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,200}\.(pdf|docx)\z/D', $name, $matches)) { return null; }
    $allowed = ['pdf'=>'application/pdf', 'docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    if ($mime !== $allowed[$matches[1]]) { return null; }
    $base = realpath(APP_ROOT.'/storage/public-post-files');
    if ($base === false) { return null; }
    $path = realpath($base.'/'.$name);
    return $path !== false && dirname($path) === $base && is_file($path) && is_readable($path) ? $path : null;
}

/** Published public posts are readable by anyone; file associations belong in the database. */
function public_post_attachments(array $post): array
{
    if (empty($post['id'])) { return []; }
    $rows = query('SELECT id, post_id, original_filename, stored_filename, mime_type, file_size FROM public_post_files WHERE post_id=? ORDER BY id', [(int)$post['id']])->fetchAll();
    $attachments = [];
    foreach ($rows as $row) {
        $path = public_post_file_path($row);
        if ($path === null) { continue; }
        $attachments[] = [
            'path'=>'/post-file.php?id='.(int)$row['id'],
            'label'=>$row['original_filename'],
            'format'=>$row['mime_type'] === 'application/pdf' ? 'PDF' : 'DOCX',
            'size'=>max(1, (int)ceil(filesize($path) / 1024)),
        ];
    }
    return $attachments;
}
