<?php
declare(strict_types=1);
/** Connect a seeded dataset only if its original identity and field set remain intact. */
function new_open_dataset_matches(array $dataset, string $slug, string $title): bool {
    if (($dataset['slug'] ?? '') !== $slug || ($dataset['title'] ?? '') !== $title) return false;
    static $schemas=null;
    if ($schemas===null) {
        $sources=json_decode((string)file_get_contents(APP_ROOT.'/database/new-open-datasets-2026.json'),true,512,JSON_THROW_ON_ERROR);
        $schemas=[]; foreach($sources as $source) { $keys=array_keys($source['fields']); sort($keys); $schemas[$source['slug']]=$keys; }
    }
    $fields=json_decode((string)$dataset['fields'],true,512,JSON_THROW_ON_ERROR);
    if (!is_array($fields) || !isset($schemas[$slug])) return false;
    $keys=array_keys($fields); sort($keys);
    return $keys===$schemas[$slug]
      && (bool)query('SELECT 1 FROM public_content_seed_markers WHERE seed_key=?',['open-dataset-owned-v1-'.$slug.'-'.$dataset['id']])->fetchColumn()
      && (bool)query('SELECT 1 FROM dataset_records WHERE dataset_id=? LIMIT 1',[$dataset['id']])->fetchColumn();
}
/** MySQL JSON objects reorder keys; restore the authored order for these datasets. */
function open_dataset_ordered_fields(array $dataset): array {
    $fields=json_decode((string)$dataset['fields'],true,512,JSON_THROW_ON_ERROR);
    $sources=json_decode((string)file_get_contents(APP_ROOT.'/database/new-open-datasets-2026.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($sources as $source) {
        if ($source['slug']===($dataset['slug']??null) && new_open_dataset_matches($dataset,$source['slug'],$source['title'])) {
            $ordered=[]; foreach($source['fields'] as $key=>$_) $ordered[$key]=$fields[$key]; return $ordered;
        }
    }
    return $fields;
}
