<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/customer.php';
$u=customer_user(); $id=(int)($_GET['id']??0); $ticket=null;
if($id) {
    $ticket=query('SELECT t.*,d.name department_name FROM customer_tickets t JOIN departments d ON d.id=t.department_id WHERE t.id=?',[$id])->fetch();
    if(!$ticket) { abort_page(404,'문의를 찾을 수 없습니다','문의 목록에서 다시 확인해 주세요.'); }
    require_ticket_scope($u,$ticket);
    audit('ticket_view','success',['object_type'=>'ticket','object_id'=>$id,'department_id'=>(int)$ticket['department_id'],'authz_decision'=>'scope_checked','http_status'=>200]);
}
page_header($u['role']==='STAFF'?'고객 문의 처리':'나의 고객의 소리','customer');
sub_hero($u['role']==='STAFF'?'고객 문의 처리':'나의 고객의 소리',$u['role']==='STAFF'?'현재 담당 부서에 접수된 문의를 확인하고 답변합니다.':'접수한 문의와 답변을 확인하세요.','고객참여');
?>
<main id="main" class="container content-section">
<?php if($ticket):?>
<article class="notice-detail"><span class="category"><?=e($ticket['category'])?></span><h2><?=e($ticket['title'])?></h2><p class="muted">접수번호 HCS-<?=sprintf('%04d',$id)?> · <?=e($ticket['department_name'])?> · <?=e($ticket['created_at'])?> · <?=$ticket['status']==='ANSWERED'?'답변 완료':'접수 완료'?></p><div class="article-body"><?=nl2br(e($ticket['body']))?></div>
<?php if($ticket['reply']!==null):?><section class="info-box"><h3>담당 부서 답변</h3><p><?=nl2br(e($ticket['reply']))?></p><small><?=e($ticket['answered_at'])?></small></section>
<?php elseif($u['role']==='STAFF'):?><form class="service-form" method="post" action="/customer/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="reply"><input type="hidden" name="id" value="<?=$id?>"><label for="reply">담당 부서 답변</label><textarea id="reply" name="reply" maxlength="5000" rows="6" required></textarea><button class="button">답변 등록</button></form><?php endif;?>
<a class="button button-outline" href="/customer/tickets.php">문의 목록</a></article>
<?php elseif(isset($_GET['new']) && $u['role']==='VISITOR'):?>
<section class="panel service-form-panel"><h2>고객의 소리 작성</h2><p class="muted">실습용 내용으로 작성해 주세요. 실명·연락처는 수집하지 않습니다.</p><form class="service-form" method="post" action="/customer/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><label for="category">문의 분야</label><select id="category" name="category"><?php foreach(ticket_categories() as $category=>$dept):?><option><?=e($category)?></option><?php endforeach;?></select><label for="title">제목</label><input id="title" name="title" maxlength="200" required><label for="body">문의 내용</label><textarea id="body" name="body" maxlength="5000" rows="8" required></textarea><button class="button">문의 접수</button></form></section>
<?php else:
$rows=$u['role']==='STAFF'?query('SELECT * FROM customer_tickets WHERE department_id=? ORDER BY id DESC',[$u['department_id']])->fetchAll():query('SELECT * FROM customer_tickets WHERE user_id=? ORDER BY id DESC',[$u['id']])->fetchAll(); ?>
<div class="list-tools"><p>전체 <strong><?=count($rows)?></strong>건 · 비공개 문의</p><?php if($u['role']==='VISITOR'):?><a class="button" href="?new=1">문의 작성 +</a><?php else:?><a class="button button-outline" href="/portal/">직원 업무 현황</a><?php endif;?></div><div class="table-wrap"><table><thead><tr><th>분야</th><th>제목</th><th>접수일</th><th>처리 상태</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=e($row['category'])?></td><td><a class="table-title" href="?id=<?=$row['id']?>"><?=e($row['title'])?></a></td><td class="nowrap"><?=e(substr($row['created_at'],0,10))?></td><td><span class="badge"><?=$row['status']==='ANSWERED'?'답변 완료':'접수 완료'?></span></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4" class="empty">접수된 문의가 없습니다.</td></tr><?php endif;?></tbody></table></div>
<?php endif;?></main><?php page_footer(); ?>
