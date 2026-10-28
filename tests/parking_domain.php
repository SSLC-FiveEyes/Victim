<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { exit(1); }
require_once (getenv('AIRPORT_APP_ROOT') ?: dirname(__DIR__)).'/app/reservations.php';
$checks=0;
function parking_check(bool $value, string $message): void { global $checks; if (!$value) { throw new RuntimeException($message); } $checks++; }
foreach ([[0,0],[30,0],[31,500],[120,3000],[1440,12000],[1500,13000]] as [$minutes,$expected]) { parking_check(parking_fee($minutes)===$expected,'Tariff boundary '.$minutes); }
parking_check(parking_fee(120,12000,'compact')===1500,'Compact synthetic discount');
parking_check(parking_fee(1440,9000)===9000,'Zone daily cap');
$date=(new DateTimeImmutable('+51 days'))->format('Y-m-d');
$period=parking_period($date.'T10:00',$date.'T12:00','standard');
parking_check(count(parking_hours($period['start'],$period['end']))===2,'Half-open hourly interval');
$pdo=db();
try {
    $pdo->beginTransaction();
    $zone=query('SELECT * FROM parking_zones ORDER BY id LIMIT 1')->fetch();
    if (!$zone) { throw new RuntimeException('Parking seed is required'); }
    $u=query("SELECT * FROM users WHERE username='visitor_a'")->fetch();
    $before=parking_quote($zone,$period);
    query('INSERT INTO reservations(user_id,offer_id,visit_date,quantity) VALUES(?,?,?,1)',[$u['id'],$zone['offer_id'],$date]);
    $id=(int)$pdo->lastInsertId();
    $after=parking_quote($zone,$period);
    parking_check($after['remaining']===max(0,$before['remaining']-1),'Existing date-only application consumes capacity');
    query("UPDATE reservations SET status='CANCELLED' WHERE id=?",[$id]);
    parking_check(parking_quote($zone,$period)['remaining']===$before['remaining'],'Date-only cancellation returns availability');
    $pdo->rollBack();
} catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
echo json_encode(['checks'=>$checks,'legacy_fixture'=>'rolled_back','scope'=>'synthetic parking tariff and backwards-compatible capacity'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
