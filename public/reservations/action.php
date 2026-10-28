<?php
require_once dirname(__DIR__,2).'/app/reservations.php';
if($_SERVER['REQUEST_METHOD']!=='POST') { header('Allow: POST'); abort_page(405,'지원하지 않는 요청입니다','신청 화면의 버튼을 이용해 주세요.'); }
$u=login_required(); check_csrf();
if($u['role']!=='VISITOR') { abort_page(403,'일반 이용자 계정이 필요합니다','일반 이용자 계정으로 가상 신청을 이용해 주세요.'); }
$action=(string)($_POST['action']??'');
if($action==='parking_create') {
    try {
        if(($_POST['acknowledge']??'')!=='1') { throw new ParkingProblem(422,'가상 신청 안내를 확인해 주세요','실제 주차면 확보·결제가 이루어지지 않는다는 안내에 동의해 주세요.'); }
        $result=parking_create($u,(int)($_POST['offer_id']??0),(string)($_POST['entry_at']??''),(string)($_POST['exit_at']??''),(string)($_POST['vehicle_type']??''),(string)($_POST['request_key']??''));
        audit('parking_create',$result['duplicate']?'duplicate':'success',['object_type'=>'reservation','object_id'=>$result['id'],'to_status'=>'CONFIRMED','http_status'=>303]);
        redirect_to('/account/reservations.php?id='.$result['id'],$result['duplicate']?'이미 접수한 신청입니다. 같은 신청을 추가로 만들지 않았습니다.':'가상 주차 신청이 접수되었습니다. 실제 주차면 확보·결제는 발생하지 않습니다.');
    } catch(ParkingProblem $ex) {
        audit('parking_create','denied',['object_type'=>'reservation','reason'=>$ex->httpStatus===409?'capacity_or_duplicate':'validation','http_status'=>$ex->httpStatus]);
        abort_page($ex->httpStatus,$ex->heading,$ex->getMessage());
    }
}
if($action==='cancel') {
    $id=(int)($_POST['id']??0); $r=query('SELECT * FROM reservations WHERE id=?',[$id])->fetch();
    if(!$r) { abort_page(404,'신청을 찾을 수 없습니다','신청 목록을 확인해 주세요.'); }
    if((int)$r['user_id']!==(int)$u['id']) { audit('reservation_cancel','denied',['object_type'=>'reservation','object_id'=>$id,'reason'=>'owner','http_status'=>403]); abort_page(403,'접근 권한이 없습니다','본인의 신청만 변경할 수 있습니다.'); }
    if(query('SELECT 1 FROM parking_bookings WHERE reservation_id=?',[$id])->fetchColumn()) {
        try { parking_cancel($u,$id); }
        catch(ParkingProblem $ex) { audit('parking_cancel','denied',['object_type'=>'reservation','object_id'=>$id,'reason'=>'state_or_time','http_status'=>$ex->httpStatus]); abort_page($ex->httpStatus,$ex->heading,$ex->getMessage()); }
        audit('parking_cancel','success',['object_type'=>'reservation','object_id'=>$id,'from_status'=>'CONFIRMED','to_status'=>'CANCELLED','http_status'=>303]);
        redirect_to('/account/reservations.php?id='.$id,'가상 주차 신청을 취소했습니다. 해당 시간의 가상 정원이 반환되었습니다.');
    }
    if(!query("UPDATE reservations SET status='CANCELLED' WHERE id=? AND user_id=? AND status='REQUESTED'",[$id,$u['id']])->rowCount()) { abort_page(409,'이미 취소된 신청입니다','목록에서 상태를 확인해 주세요.'); }
    audit('reservation_cancel','success',['object_type'=>'reservation','object_id'=>$id,'from_status'=>'REQUESTED','to_status'=>'CANCELLED','http_status'=>303]);
    redirect_to('/account/reservations.php','신청을 취소했습니다.');
}
if($action!=='create') { abort_page(422,'요청을 확인해 주세요','지원하지 않는 신청입니다.'); }
$offerId=(int)($_POST['offer_id']??0); $date=(string)($_POST['visit_date']??'');
if(parking_zone_for_offer($offerId)) { abort_page(409,'주차 신청 절차를 확인해 주세요','주차 상품에서 입·출차 시각과 차종을 선택하고 요금·가능 여부를 확인해 주세요.'); }
$quantity=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4]]);
$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
if(!$quantity || !$dt || $dt->format('Y-m-d')!==$date || $date<date('Y-m-d') || $date>date('Y-m-d',strtotime('+90 days'))) { abort_page(422,'신청 내용을 확인해 주세요','오늘부터 90일 이내의 날짜와 1~4개의 수량을 입력해 주세요.'); }
$pdo=db();
try {
    $pdo->beginTransaction();
    $offer=query('SELECT * FROM service_offers WHERE id=? FOR UPDATE',[$offerId])->fetch();
    if(!$offer) { $pdo->rollBack(); abort_page(404,'상품을 찾을 수 없습니다','통합예약 목록을 확인해 주세요.'); }
    $used=(int)query("SELECT COALESCE(SUM(quantity),0) FROM reservations WHERE offer_id=? AND visit_date=? AND status='REQUESTED'",[$offerId,$date])->fetchColumn();
    if($used+$quantity>(int)$offer['capacity']) { $pdo->rollBack(); abort_page(409,'해당 날짜의 신청이 마감되었습니다','다른 날짜 또는 상품을 선택해 주세요.'); }
    query('INSERT INTO reservations(user_id,offer_id,visit_date,quantity) VALUES(?,?,?,?)',[$u['id'],$offerId,$date,$quantity]); $id=(int)$pdo->lastInsertId(); $pdo->commit();
    audit('reservation_create','success',['object_type'=>'reservation','object_id'=>$id,'to_status'=>'REQUESTED','http_status'=>303]);
    redirect_to('/account/reservations.php','가상 신청이 접수되었습니다. 실제 예약·결제는 발생하지 않습니다.');
} catch(Throwable $e) { if($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
