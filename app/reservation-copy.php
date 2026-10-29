<?php
declare(strict_types=1);

function reservation_copy_fields(): array { return ['kind','title','location','summary','description','price','capacity']; }
function reservation_copy_entries(): array {
    static $entries=null;
    if ($entries===null) {
        $manifest=json_decode(file_get_contents(dirname(__DIR__).'/database/reservation-copy-2026-10-29.json'),true,512,JSON_THROW_ON_ERROR);
        $entries=$manifest['entries'];
    }
    return $entries;
}
function reservation_copy_matches(array $row, array $reference): bool {
    foreach (reservation_copy_fields() as $field) {
        if (!array_key_exists($field,$row) || !array_key_exists($field,$reference) || (string)$row[$field] !== (string)$reference[$field]) { return false; }
    }
    return true;
}
function reservation_copy_for_seed(array $row): array {
    foreach (reservation_copy_entries() as $entry) {
        if (reservation_copy_matches($row,$entry['before'])) { return $entry['after']; }
    }
    return $row;
}
