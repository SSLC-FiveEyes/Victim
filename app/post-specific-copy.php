<?php
declare(strict_types=1);

/** Seed only exact original entries; user-created and edited records are not touched. */
function post_specific_copy_for_seed(array $post): array {
    static $entries=null;
    if ($entries === null) {
        $path=dirname(__DIR__).'/database/public-post-specific-copy-2026-10-29.json';
        $entries=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    }
    foreach ($entries as $entry) {
        if (($post['category']??null)===$entry['category'] && ($post['title']??null)===$entry['title']
            && ($post['published_on']??null)===$entry['published_on']
            && in_array($post['body']??null,$entry['accepted_old'],true)) {
            $post['body']=$entry['new'];
            break;
        }
    }
    return $post;
}
