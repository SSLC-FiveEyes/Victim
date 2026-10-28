<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { exit(1); }
require_once (getenv('AIRPORT_APP_ROOT') ?: dirname(__DIR__)).'/app/reservations.php';
$manifest=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
if (($manifest['suite']??'')!=='parking-http-2026-10-28' || empty($manifest['started_at'])) { throw new RuntimeException('A parking test manifest is required'); }
$removed=[];
foreach ($manifest['attempts']??[] as $attempt) {
    if (!in_array($attempt['username']??'', ['visitor_a','visitor_b'],true) || !preg_match('/\A[a-f0-9]{64}\z/',$attempt['request_key']??'')) { throw new RuntimeException('Unexpected test manifest owner or request key'); }
    $u=query('SELECT * FROM users WHERE username=?',[$attempt['username']])->fetch();
    $r=query('SELECT p.*,r.offer_id,r.status core_status FROM parking_bookings p JOIN reservations r ON r.id=p.reservation_id WHERE p.user_id=? AND p.request_key=?',[$u['id'],$attempt['request_key']])->fetch();
    if (!$r) { continue; }
    if (!in_array((int)$r['reservation_id'],$manifest['created_ids']??[],true)) { throw new RuntimeException('Refusing to remove a booking whose ID was not observed by this test'); }
    if ($r['created_at']<$manifest['started_at']) { throw new RuntimeException('Refusing to remove a record from before this test'); }
    if ($r['status']==='CONFIRMED') { parking_cancel($u,(int)$r['reservation_id']); }
    $pdo=db(); $pdo->beginTransaction();
    try {
        $locked=query('SELECT status FROM parking_bookings WHERE reservation_id=? FOR UPDATE',[$r['reservation_id']])->fetchColumn();
        if ($locked!=='CANCELLED') { throw new RuntimeException('Only cancelled test records may be removed'); }
        if (query('SELECT status FROM reservations WHERE id=? FOR UPDATE',[$r['reservation_id']])->fetchColumn()!=='CANCELLED') { throw new RuntimeException('Core and parking cancellation must agree'); }
        query('DELETE FROM parking_history WHERE reservation_id=?',[$r['reservation_id']]);
        query('DELETE FROM parking_bookings WHERE reservation_id=? AND user_id=? AND request_key=?',[$r['reservation_id'],$u['id'],$attempt['request_key']]);
        query("DELETE FROM reservations WHERE id=? AND user_id=? AND status='CANCELLED'",[$r['reservation_id'],$u['id']]);
        $pdo->commit(); $removed[]=(int)$r['reservation_id'];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}
foreach ($manifest['generic_records']??[] as $record) {
    $u=query("SELECT id FROM users WHERE username='visitor_a'")->fetchColumn();
    $r=query('SELECT * FROM reservations WHERE id=?',[(int)$record['id']])->fetch();
    if (!$r) { continue; }
    if ((int)$r['user_id']!==(int)$u || (int)$r['offer_id']!==(int)$record['offer_id'] || $r['visit_date']!==$record['visit_date'] || (int)$r['quantity']!==1 || $r['status']!=='CANCELLED' || $r['created_at']<$manifest['started_at'] || query('SELECT 1 FROM parking_bookings WHERE reservation_id=?',[$r['id']])->fetchColumn()) { throw new RuntimeException('Refusing to remove an unmatched date-only test record'); }
    query("DELETE FROM reservations WHERE id=? AND user_id=? AND status='CANCELLED'",[$r['id'],$u]); $removed[]=(int)$r['id'];
}
audit('parking_test_cleanup','success',['object_type'=>'reservation','reason'=>'manifest_scoped_cancelled_records','http_status'=>200]);
echo json_encode(['removed_test_ids'=>$removed,'logs'=>'retained','zero_inventory_slots'=>'retained'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT).PHP_EOL;
