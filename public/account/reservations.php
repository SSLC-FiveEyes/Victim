<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
$u=login_required(); if($u['role']!=='VISITOR') { abort_page(403,'일반 이용자 계정이 필요합니다','나의 신청은 일반 이용자 계정에서 확인할 수 있습니다.'); }
$id=(int)($_GET['id']??0);
if($id) {
    $r=query('SELECT user_id FROM reservations WHERE id=?',[$id])->fetch();
    if(!$r) { abort_page(404,'신청을 찾을 수 없습니다','신청 목록을 확인해 주세요.'); }
    if((int)$r['user_id']!==(int)$u['id']) { audit('reservation_view','denied',['object_type'=>'reservation','object_id'=>$id,'reason'=>'owner','http_status'=>403]); abort_page(403,'접근 권한이 없습니다','본인의 신청만 조회할 수 있습니다.'); }
}
$rows=query('SELECT r.*,o.title,o.kind,o.location FROM reservations r JOIN service_offers o ON o.id=r.offer_id WHERE r.user_id=?'.($id?' AND r.id=?':'').' ORDER BY r.id DESC',$id?[$u['id'],$id]:[$u['id']])->fetchAll();
audit('reservation_view','success',['object_type'=>'reservation','object_id'=>$id?:null,'http_status'=>200]);
page_header('나의 신청','reservations'); sub_hero('나의 신청','신청한 가상 상품과 처리 상태를 확인하세요.','통합예약');
?>
<main id="main" class="container content-section"><div class="list-tools"><p>내 신청 <strong><?=count($rows)?></strong>건</p><a class="button" href="/reservations/">상품 더 보기</a></div><div class="table-wrap"><table><thead><tr><th>신청번호</th><th>상품</th><th>희망일</th><th>수량</th><th>상태</th><th>관리</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><a href="?id=<?=$r['id']?>">HR-<?=sprintf('%05d',$r['id'])?></a></td><td><span class="category"><?=e($r['kind'])?></span><p><?=e($r['title'])?></p></td><td class="nowrap"><?=e($r['visit_date'])?></td><td><?=$r['quantity']?></td><td><?=$r['status']==='CANCELLED'?'취소':'가상 접수'?></td><td><?php if($r['status']==='REQUESTED'):?><form method="post" action="/reservations/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="button button-outline">취소</button></form><?php endif;?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6" class="empty">신청 내역이 없습니다. 통합예약에서 원하는 서비스를 살펴보세요.</td></tr><?php endif;?></tbody></table></div></main><?php page_footer(); ?>
