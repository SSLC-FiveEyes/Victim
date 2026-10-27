<?php
function synthetic_statistics(int $year): array {
    $rows=[];
    foreach(['하늘','가람','누리'] as $a=>$airport) {
        for($month=1;$month<=12;$month++) {
            $passengers=120000+$a*31000+$month*2300+($year-2016)*1700;
            $rows[]=['year'=>$year,'month'=>$month,'airport'=>$airport,'passengers'=>$passengers,'flights'=>intdiv($passengers,120),'synthetic'=>true];
        }
    }
    return $rows;
}
function statistics_year(): int {
    $year=filter_var($_GET['year']??2026,FILTER_VALIDATE_INT,['options'=>['min_range'=>2016,'max_range'=>2026]]);
    if(!$year) { http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo '{"error":"year must be 2016..2026"}'; exit; }
    return $year;
}
