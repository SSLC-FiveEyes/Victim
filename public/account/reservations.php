<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/reservations.php';
$u=login_required(); if($u['role']!=='VISITOR') { abort_page(403,'일반 이용자 계정이 필요합니다','나의 신청은 일반 이용자 계정에서 확인할 수 있습니다.'); }
$id=(int)($_GET['id']??0);
if($id) {
    $owner=query('SELECT user_id FROM reservations WHERE id=?',[$id])->fetch();
    if(!$owner) { abort_page(404,'신청을 찾을 수 없습니다','신청 목록을 확인해 주세요.'); }
    if((int)$owner['user_id']!==(int)$u['id']) { audit('reservation_view','denied',['object_type'=>'reservation','object_id'=>$id,'reason'=>'owner','http_status'=>403]); abort_page(403,'접근 권한이 없습니다','본인의 신청만 조회할 수 있습니다.'); }
}
$rows=query('SELECT r.*,o.title,o.kind,o.location,p.entry_at,p.exit_at,p.vehicle_type,p.estimated_fee,p.tariff_version,p.status parking_status,z.name zone_name FROM reservations r JOIN service_offers o ON o.id=r.offer_id LEFT JOIN parking_bookings p ON p.reservation_id=r.id LEFT JOIN parking_zones z ON z.id=p.zone_id WHERE r.user_id=?'.($id?' AND r.id=?':'').' ORDER BY r.id DESC',$id?[$u['id'],$id]:[$u['id']])->fetchAll();
audit('reservation_view','success',['object_type'=>'reservation','object_id'=>$id?:null,'http_status'=>200]);
page_header('나의 신청','reservations'); sub_hero('나의 신청','신청한 상품과 처리 상태를 확인하세요.','통합예약');
?>
<main id="main" class="container content-section"><div class="list-tools"><p>내 신청 <strong><?=count($rows)?></strong>건</p><a class="button" href="/reservations/">상품 더 보기</a></div>
<?php if($id && $rows && $rows[0]['parking_status']): $detail=$rows[0]; $history=query('SELECT previous_status,new_status,created_at FROM parking_history WHERE reservation_id=? ORDER BY id',[$id])->fetchAll();?>
<section class="panel detail-panel"><span class="category">주차 신청</span><h2>HR-<?=sprintf('%05d',$id)?> · <?=e($detail['title'])?></h2><p class="article-lead"><?=$detail['parking_status']==='CANCELLED'?'취소 완료':'신청 접수'?></p><dl class="meta-grid"><div><dt>주차구역</dt><dd><?=e($detail['zone_name'])?></dd></div><div><dt>차종</dt><dd><?=e(parking_vehicle_label($detail['vehicle_type']))?> · 1대</dd></div><div><dt>입차 예정</dt><dd><?=e(substr($detail['entry_at'],0,16))?></dd></div><div><dt>출차 예정</dt><dd><?=e(substr($detail['exit_at'],0,16))?></dd></div><div><dt>접수 시 안내 요금</dt><dd><?=number_format($detail['estimated_fee'])?>원</dd></div><div><dt>신청번호</dt><dd>HR-<?=sprintf('%05d',$id)?></dd></div></dl><p class="muted">실제 주차면 확보·결제는 발생하지 않습니다. 입·출차 시각은 예정일이며 실제 이용 여부를 확인하지 않습니다. 입차 예정 시각 전까지 본인이 취소할 수 있습니다.</p><h3>처리 이력</h3><?php foreach($history as $event):?><p class="history-item"><span class="badge"><?=$event['new_status']==='CONFIRMED'?'신청 접수':'취소 완료'?></span><time><?=e($event['created_at'])?></time></p><?php endforeach;?></section>
<?php endif;?>
<div class="table-wrap"><table><thead><tr><th>신청번호</th><th>상품</th><th>이용 예정</th><th>수량</th><th>상태</th><th>관리</th></tr></thead><tbody>
<?php foreach($rows as $r): $isParking=$r['parking_status']!==null; $canCancel=$r['status']==='REQUESTED'&&(!$isParking||new DateTimeImmutable($r['entry_at'])>new DateTimeImmutable());?>
<tr><td><a href="?id=<?=$r['id']?>">HR-<?=sprintf('%05d',$r['id'])?></a></td><td><span class="category"><?=e($r['kind'])?></span><p><?=e($r['title'])?></p><?php if($isParking):?><small><?=e($r['zone_name'])?> · <?=number_format($r['estimated_fee'])?>원 (예시)</small><?php endif;?></td><td><?php if($isParking):?><?=e(substr($r['entry_at'],0,16))?><br>~ <?=e(substr($r['exit_at'],0,16))?><?php else:?><?=e($r['visit_date'])?><?php if($r['kind']==='주차'):?><small class="table-sub">기존 날짜형 신청</small><?php endif;?><?php endif;?></td><td><?=$r['quantity']?><?=$isParking?'대':''?></td><td><?=$r['status']==='CANCELLED'?'취소':'신청 접수'?></td><td><?php if($canCancel):?><form method="post" action="/reservations/action.php" data-confirm="이 신청을 취소할까요?"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="button button-outline">취소</button></form><?php elseif($r['status']==='REQUESTED'&&$isParking):?><small>입차 예정 시각 경과</small><?php endif;?></td></tr>
<?php endforeach;?><?php if(!$rows):?><tr><td colspan="6" class="empty">신청 내역이 없습니다. 통합예약에서 원하는 서비스를 살펴보세요.</td></tr><?php endif;?></tbody></table></div><?php if($id):?><p><a class="button button-outline" href="/account/reservations.php">전체 신청 내역</a></p><?php endif;?></main><?php page_footer(); ?>
