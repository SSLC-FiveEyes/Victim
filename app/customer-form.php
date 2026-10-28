<?php
declare(strict_types=1);
function render_customer_ticket_form(array $values=[],array $errors=[]): void {
    $values+=['category'=>'시설 불편','title'=>'','body'=>''];
    ?>
<section class="panel service-form-panel"><h2>고객의 소리 작성</h2><p class="muted">실습용 내용으로 작성해 주세요. 실명·연락처는 수집하지 않습니다. 접수한 문의는 본인과 담당 부서만 확인합니다.</p>
<?php if($errors):?><div class="form-error" role="alert"><strong>입력한 내용을 확인해 주세요.</strong><ul><?php foreach($errors as $field=>$message):?><li><a href="#<?=e($field)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<form class="service-form" method="post" action="/customer/action.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create">
<label for="category">문의 분야</label><select id="category" name="category" required <?php if(isset($errors['category'])):?>aria-invalid="true" aria-describedby="category-error"<?php endif;?>><?php if(!isset(ticket_categories()[$values['category']])):?><option value="" selected>분야를 선택해 주세요</option><?php endif;?><?php foreach(ticket_categories() as $category=>$department):?><option value="<?=e($category)?>" <?=$values['category']===$category?'selected':''?>><?=e($category)?></option><?php endforeach;?></select><?php if(isset($errors['category'])):?><p class="form-error" id="category-error"><?=e($errors['category'])?></p><?php endif;?>
<label for="title">제목 <small>200자 이내</small></label><input id="title" name="title" maxlength="200" required value="<?=e($values['title'])?>" <?php if(isset($errors['title'])):?>aria-invalid="true" aria-describedby="title-error"<?php endif;?>><?php if(isset($errors['title'])):?><p class="form-error" id="title-error"><?=e($errors['title'])?></p><?php endif;?>
<label for="body">문의 내용 <small>5,000자 이내</small></label><textarea id="body" name="body" maxlength="5000" rows="8" required <?php if(isset($errors['body'])):?>aria-invalid="true" aria-describedby="body-error"<?php endif;?>><?=e($values['body'])?></textarea><?php if(isset($errors['body'])):?><p class="form-error" id="body-error"><?=e($errors['body'])?></p><?php endif;?>
<p class="muted">접수 전 내용을 확인해 주세요. 작성 취소를 누르면 접수하지 않고 문의 목록으로 이동합니다.</p><div class="form-actions"><button class="button" type="submit">문의 접수</button><a class="button button-outline" href="/customer/tickets.php">작성 취소</a></div>
</form></section>
<?php }
