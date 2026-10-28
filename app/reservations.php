<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

final class ParkingProblem extends RuntimeException {
    public function __construct(public readonly int $httpStatus, public readonly string $heading, string $message) {
        parent::__construct($message);
    }
}

function parking_fee(int $minutes, int $dailyCap=12000, string $vehicleType='standard'): int {
    if ($minutes<0 || $minutes>43200 || $dailyCap<0 || !in_array($vehicleType,['standard','compact'],true)) {
        throw new InvalidArgumentException('Invalid synthetic parking tariff input');
    }
    $days=intdiv($minutes,1440); $rest=$minutes%1440;
    $fee=$days*$dailyCap+min($dailyCap,$rest<=30?0:(int)ceil(($rest-30)/15)*500);
    return $vehicleType==='compact'?(int)ceil($fee/2):$fee;
}

function parking_vehicle_label(string $type): string { return $type==='compact'?'경형 (가상 50% 할인)':'일반 승용차'; }
function parking_zone_for_offer(int $offerId): array|false { return query('SELECT * FROM parking_zones WHERE offer_id=?',[$offerId])->fetch(); }

function parking_period(string $entry, string $exit, string $vehicle): array {
    $start=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$entry);
    $end=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$exit);
    if (!$start || !$end || $start->format('Y-m-d\TH:i')!==$entry || $end->format('Y-m-d\TH:i')!==$exit || $start->format('i')!=='00' || $end->format('i')!=='00') {
        throw new ParkingProblem(422,'입·출차 시간을 확인해 주세요','입차·출차 예정 시각을 1시간 단위로 선택해 주세요.');
    }
    $now=new DateTimeImmutable();
    if ($start<=$now || $end<=$start || $end>$now->modify('+90 days') || $end->getTimestamp()-$start->getTimestamp()>30*86400) {
        throw new ParkingProblem(422,'신청 가능한 기간을 확인해 주세요','현재 이후부터 90일 이내, 입차부터 최대 30일의 기간을 선택해 주세요. 출차는 입차보다 늦어야 합니다.');
    }
    if (!in_array($vehicle,['standard','compact'],true)) { throw new ParkingProblem(422,'차종을 확인해 주세요','일반 승용차 또는 경형을 선택해 주세요.'); }
    return ['start'=>$start,'end'=>$end,'minutes'=>(int)(($end->getTimestamp()-$start->getTimestamp())/60),'vehicle'=>$vehicle];
}

function parking_hours(DateTimeImmutable $start, DateTimeImmutable $end): array {
    $hours=[];
    for ($at=$start;$at<$end;$at=$at->modify('+1 hour')) { $hours[]=$at->format('Y-m-d H:i:s'); }
    return $hours;
}

// A pre-upgrade date-only application retains its entire day's capacity commitment.
function parking_legacy_load(int $offerId, DateTimeImmutable $start, DateTimeImmutable $end): array {
    $rows=query("SELECT r.visit_date,SUM(r.quantity) quantity FROM reservations r LEFT JOIN parking_bookings p ON p.reservation_id=r.id WHERE r.offer_id=? AND r.status='REQUESTED' AND p.reservation_id IS NULL AND r.visit_date BETWEEN ? AND ? GROUP BY r.visit_date",[$offerId,$start->format('Y-m-d'),$end->format('Y-m-d')])->fetchAll();
    return array_column($rows,'quantity','visit_date');
}

function parking_quote(array $zone, array $period): array {
    $rows=query('SELECT starts_at,reserved FROM parking_slots WHERE zone_id=? AND starts_at>=? AND starts_at<?',[$zone['id'],$period['start']->format('Y-m-d H:i:s'),$period['end']->format('Y-m-d H:i:s')])->fetchAll();
    $used=array_column($rows,'reserved','starts_at');
    $legacy=parking_legacy_load((int)$zone['offer_id'],$period['start'],$period['end']);
    $remaining=(int)$zone['capacity'];
    foreach (parking_hours($period['start'],$period['end']) as $hour) {
        $remaining=min($remaining,(int)$zone['capacity']-(int)($used[$hour]??0)-(int)($legacy[substr($hour,0,10)]??0));
    }
    return ['remaining'=>max(0,$remaining),'fee'=>parking_fee($period['minutes'],(int)$zone['daily_cap'],$period['vehicle']),'hours'=>(int)($period['minutes']/60)];
}

function parking_payload_hash(int $offerId, array $period): string {
    return hash('sha256',json_encode([$offerId,$period['start']->format('Y-m-d H:i:s'),$period['end']->format('Y-m-d H:i:s'),$period['vehicle']],JSON_THROW_ON_ERROR));
}

function parking_create(array $u, int $offerId, string $entry, string $exit, string $vehicle, string $requestKey): array {
    if ($u['role']!=='VISITOR') { throw new ParkingProblem(403,'일반 이용자 계정이 필요합니다','일반 이용자 계정으로 신청해 주세요.'); }
    $period=parking_period($entry,$exit,$vehicle);
    if (!preg_match('/\A[a-f0-9]{64}\z/',$requestKey)) { throw new ParkingProblem(422,'신청 화면을 다시 확인해 주세요','요금·가능 여부 확인 후 접수 버튼을 이용해 주세요.'); }
    $hash=parking_payload_hash($offerId,$period); $pdo=db();
    try {
        $pdo->beginTransaction();
        // Fixed lock order: account, zone, then time slots. Retries with the same key serialize.
        query('SELECT id FROM users WHERE id=? FOR UPDATE',[$u['id']])->fetch();
        $previous=query('SELECT reservation_id,request_hash FROM parking_bookings WHERE user_id=? AND request_key=?',[$u['id'],$requestKey])->fetch();
        if ($previous) {
            if (!hash_equals($previous['request_hash'],$hash)) { throw new ParkingProblem(409,'이미 사용한 신청입니다','일정이 바뀌었다면 요금·가능 여부를 다시 확인해 주세요.'); }
            $pdo->commit(); return ['id'=>(int)$previous['reservation_id'],'duplicate'=>true];
        }
        $zone=query('SELECT z.* FROM parking_zones z JOIN service_offers o ON o.id=z.offer_id WHERE z.offer_id=? AND o.kind=? FOR UPDATE',[$offerId,'주차'])->fetch();
        if (!$zone) { throw new ParkingProblem(404,'주차구역을 찾을 수 없습니다','주차 상품에서 다시 선택해 주세요.'); }
        $legacy=parking_legacy_load($offerId,$period['start'],$period['end']);
        foreach (parking_hours($period['start'],$period['end']) as $hour) {
            query('INSERT INTO parking_slots(zone_id,starts_at,reserved) VALUES(?,?,0) ON DUPLICATE KEY UPDATE reserved=reserved',[$zone['id'],$hour]);
            $used=(int)query('SELECT reserved FROM parking_slots WHERE zone_id=? AND starts_at=? FOR UPDATE',[$zone['id'],$hour])->fetchColumn();
            if ($used+(int)($legacy[substr($hour,0,10)]??0)>=(int)$zone['capacity']) { throw new ParkingProblem(409,'선택한 시간의 가상 정원이 마감되었습니다','다른 시간 또는 주차구역을 선택해 주세요. 접수 전 전체 기간의 정원을 다시 확인합니다.'); }
            query('UPDATE parking_slots SET reserved=reserved+1 WHERE zone_id=? AND starts_at=?',[$zone['id'],$hour]);
        }
        $fee=parking_fee($period['minutes'],(int)$zone['daily_cap'],$vehicle);
        query('INSERT INTO reservations(user_id,offer_id,visit_date,quantity) VALUES(?,?,?,1)',[$u['id'],$offerId,$period['start']->format('Y-m-d')]);
        $id=(int)$pdo->lastInsertId();
        query('INSERT INTO parking_bookings(reservation_id,user_id,zone_id,entry_at,exit_at,vehicle_type,estimated_fee,tariff_version,request_key,request_hash) VALUES(?,?,?,?,?,?,?,?,?,?)',[$id,$u['id'],$zone['id'],$period['start']->format('Y-m-d H:i:s'),$period['end']->format('Y-m-d H:i:s'),$vehicle,$fee,'parking-2026-10-v1',$requestKey,$hash]);
        query('INSERT INTO parking_history(reservation_id,actor_id,previous_status,new_status,request_id) VALUES(?,?,NULL,?,?)',[$id,$u['id'],'CONFIRMED',REQUEST_ID]);
        $pdo->commit();
        return ['id'=>$id,'duplicate'=>false];
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}

function parking_cancel(array $u, int $id): void {
    $pdo=db();
    try {
        $pdo->beginTransaction();
        query('SELECT id FROM users WHERE id=? FOR UPDATE',[$u['id']])->fetch();
        $initial=query('SELECT r.user_id,p.zone_id FROM reservations r JOIN parking_bookings p ON p.reservation_id=r.id WHERE r.id=?',[$id])->fetch();
        if (!$initial) { throw new ParkingProblem(404,'신청을 찾을 수 없습니다','나의 신청 목록을 확인해 주세요.'); }
        if ($u['role']!=='VISITOR' || (int)$initial['user_id']!==(int)$u['id']) { throw new ParkingProblem(403,'접근 권한이 없습니다','본인의 신청만 변경할 수 있습니다.'); }
        query('SELECT id FROM parking_zones WHERE id=? FOR UPDATE',[$initial['zone_id']])->fetch();
        $r=query('SELECT r.status core_status,p.* FROM reservations r JOIN parking_bookings p ON p.reservation_id=r.id WHERE r.id=? FOR UPDATE',[$id])->fetch();
        if ($r['status']!=='CONFIRMED' || $r['core_status']!=='REQUESTED') { throw new ParkingProblem(409,'이미 취소된 신청입니다','목록에서 현재 상태를 확인해 주세요.'); }
        if (new DateTimeImmutable($r['entry_at'])<=new DateTimeImmutable()) { throw new ParkingProblem(409,'취소 가능한 시간이 지났습니다','가상 주차 신청은 입차 예정 시각 전에 취소할 수 있습니다.'); }
        foreach (parking_hours(new DateTimeImmutable($r['entry_at']),new DateTimeImmutable($r['exit_at'])) as $hour) {
            if (!query('UPDATE parking_slots SET reserved=reserved-1 WHERE zone_id=? AND starts_at=? AND reserved>0',[$r['zone_id'],$hour])->rowCount()) { throw new RuntimeException('Parking inventory is inconsistent'); }
        }
        query("UPDATE parking_bookings SET status='CANCELLED',cancelled_at=NOW() WHERE reservation_id=?",[$id]);
        query("UPDATE reservations SET status='CANCELLED' WHERE id=?",[$id]);
        query('INSERT INTO parking_history(reservation_id,actor_id,previous_status,new_status,request_id) VALUES(?,?,?,?,?)',[$id,$u['id'],'CONFIRMED','CANCELLED',REQUEST_ID]);
        $pdo->commit();
    } catch (Throwable $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $ex; }
}
