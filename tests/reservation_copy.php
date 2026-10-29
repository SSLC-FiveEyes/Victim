<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { exit(1); }
$root=getenv('AIRPORT_APP_ROOT') ?: dirname(__DIR__);
require_once $root.'/app/reservation-copy.php';
$content=json_decode(file_get_contents($root.'/database/content.json'),true,512,JSON_THROW_ON_ERROR);
$offers=$content['offers'];
if (count($offers)!==36) { throw new RuntimeException('Expected 36 seeded offers'); }
foreach ($offers as $offer) {
    $updated=reservation_copy_for_seed($offer);
    foreach (['kind','title','price','capacity'] as $key) {
        if ((string)$updated[$key] !== (string)$offer[$key]) { throw new RuntimeException('Offer identity or capacity changed'); }
    }
    if ($updated===$offer) { throw new RuntimeException('Known source did not receive revised copy: '.$offer['title']); }
    if (str_contains($updated['description'],'실습용') || str_contains($updated['summary'],'가상 신청')) { throw new RuntimeException('Repetitive copy remains'); }
    $custom=$offer; $custom['summary'].=' (사용자 변경)';
    if (reservation_copy_for_seed($custom)!==$custom) { throw new RuntimeException('Custom data must not be overwritten'); }
}
echo 'Reservation copy: 36 seed rows transformed, commercial values preserved, custom changes untouched.'.PHP_EOL;
