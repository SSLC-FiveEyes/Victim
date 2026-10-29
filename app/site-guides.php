<?php
declare(strict_types=1);

/** Stable representation independent of MySQL JSON object key ordering. */
function guide_canonical_value(mixed $value): mixed {
    if (!is_array($value)) { return $value; }
    if (!array_is_list($value)) { ksort($value, SORT_STRING); }
    foreach ($value as $key => $item) { $value[$key] = guide_canonical_value($item); }
    return $value;
}
function guide_canonical_json(array $value): string {
    return json_encode(guide_canonical_value($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
function guide_source_hash(array $value): string { return hash('sha256', guide_canonical_json($value)); }

/** Merged source catalog: later detail files take precedence over base entries. */
function site_guide_sources(): array {
    $items=[];
    foreach (['enrichment-hac.json','enrichment-disclosure-esg.json','enrichment-services.json','detail-disclosure-policy.json','detail-open-data.json','detail-project-years.json'] as $file) {
        $path=dirname(__DIR__).'/database/'.$file;
        if (is_file($path)) { $items=array_replace($items,json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR)); }
    }
    return $items;
}

/** Overlay persisted guides over shipped source; missing keys keep their original source. */
function site_guide_overlay(array $sources): array {
    try {
        $rows=query('SELECT topic_key, content_json, is_enabled FROM site_guides')->fetchAll();
    } catch (PDOException $error) {
        // Pre-migration installations retain their current read-only page rendering.
        if ($error->getCode() === '42S02') { return $sources; }
        throw $error;
    }
    foreach ($rows as $row) {
        $key=$row['topic_key'];
        // A database row cannot create routes or expose arbitrary unrelated entries.
        if (!array_key_exists($key,$sources)) { continue; }
        if (!(bool)$row['is_enabled']) { unset($sources[$key]); continue; }
        $entry=json_decode($row['content_json'],true,512,JSON_THROW_ON_ERROR);
        if (!is_array($entry) || !isset($entry['lead'], $entry['sections']) || !is_string($entry['lead']) || !is_array($entry['sections'])) {
            throw new UnexpectedValueException('Invalid structured guide: '.$key);
        }
        $sources[$key]=$entry;
    }
    return $sources;
}
