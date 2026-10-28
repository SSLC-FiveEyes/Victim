<?php
declare(strict_types=1);
require_once __DIR__.'/site.php';

function editorial_feature(string $key): ?array {
    return site_content()['features'][$key] ?? null;
}

function editorial_for_post(array $post): ?array {
    foreach (site_content()['features'] ?? [] as $feature) {
        if (($feature['post_title'] ?? '') === $post['title'] && ($feature['post_body'] ?? '') === $post['body']) {
            return $feature;
        }
    }
    return null;
}

function public_flight_schedule(): array {
    return site_content()['flights'] ?? [];
}

function public_flight_date(): string {
    $value = limited_text($_GET['date'] ?? date('Y-m-d'), 10);
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || $value < '2026-01-01' || $value > '2027-12-31') {
        abort_page(422, '조회 날짜를 확인해 주세요', '2026년부터 2027년 사이의 올바른 날짜를 선택해 주세요.');
    }
    return $value;
}

function public_post_status(array $post): string {
    if (!$post['closes_on']) { return '공개자료'; }
    if ($post['published_on'] > date('Y-m-d')) { return '예정'; }
    return $post['closes_on'] < date('Y-m-d') ? '마감' : '안내 중';
}
