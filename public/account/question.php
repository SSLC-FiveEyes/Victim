<?php
require_once dirname(__DIR__,2).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/profile.php';
require_once APP_ROOT.'/app/auth/questions.php';
$u=profile_user();
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','질문 관리 화면을 이용해 주세요.'); }
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    try {
        question_update($u,$_POST);
        audit('recovery_question_update','success',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>'current_password_verified','http_status'=>303]);
        redirect_to('/account/question.php','비밀번호 찾기 질문과 답변을 저장했습니다.');
    } catch (RecoveryProblem $ex) {
        $errors=$ex->errors; http_response_code($ex->httpStatus);
        audit('recovery_question_update','denied',['object_type'=>'user','object_id'=>(int)$u['id'],'reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
    }
}
$current=query('SELECT question_key FROM account_recovery_questions WHERE user_id=?',[$u['id']])->fetchColumn();
page_header('비밀번호 찾기 질문','customer'); sub_hero('비밀번호 찾기 질문','로그인한 상태에서 질문과 답변을 관리합니다.','나의 이용내역');
?>
<main id="main" class="container content-section"><nav class="section-links" aria-label="나의 서비스"><a href="/account/">나의 이용내역</a><a href="/account/profile.php">내 정보</a><a href="/account/recovery.php">복구코드 관리</a></nav>
<section class="panel service-form-panel"><h2>질문과 답변 설정</h2><p><?=$current?'현재 질문: '.e(recovery_questions()[$current]??'설정됨'):'아직 질문이 설정되지 않았습니다.'?></p><p>답변은 저장 후 다시 표시되지 않습니다.</p>
<?php if($errors):?><div class="form-error" role="alert"><ul><?php foreach($errors as $field=>$message):?><li><a href="#<?=e($field)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<form class="service-form" method="post" action="/account/question.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label for="current_password">현재 비밀번호</label><input id="current_password" name="current_password" type="password" maxlength="1024" autocomplete="current-password" required>
<label for="question_key">질문</label><select id="question_key" name="question_key" required><option value="">질문 선택</option><?php foreach(recovery_questions() as $key=>$label):?><option value="<?=e($key)?>" <?=$current===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select>
<label for="question_answer">새 답변</label><input id="question_answer" name="question_answer" type="password" minlength="2" maxlength="100" autocomplete="off" required><small>공백과 대소문자를 포함해 입력한 답변을 기억해 주세요. 앞뒤 공백은 제외됩니다.</small><button class="button" type="submit">질문과 답변 저장</button></form></section></main><?php page_footer(); ?>
