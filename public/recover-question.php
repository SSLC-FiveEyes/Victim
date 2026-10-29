<?php
require_once dirname(__DIR__).'/app/views/layout.php';
require_once APP_ROOT.'/app/auth/questions.php';
if ($current=user()) { redirect_to($current['role']==='VISITOR'?'/account/profile.php':home_for($current)); }
if (!in_array($_SERVER['REQUEST_METHOD'],['GET','POST'],true)) { header('Allow: GET, POST'); abort_page(405,'지원하지 않는 요청입니다','비밀번호 찾기 화면을 이용해 주세요.'); }
$errors=[]; $username=''; $question=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf(); $username=question_username($_POST['username']??null);
    if (($_POST['action']??'')==='find') {
        $question=question_lookup($username);
        if ($question===null) { $errors=['username'=>'질문이 설정된 일반 회원 아이디를 확인해 주세요.']; http_response_code(422); }
    } elseif (($_POST['action']??'')==='reset') {
        $question=question_lookup($username);
        try {
            $id=question_reset($_POST,(string)($_SERVER['REMOTE_ADDR']??''));
            audit('password_recovery','success',['object_type'=>'user','object_id'=>$id,'reason'=>'recovery_question_verified','http_status'=>303]);
            session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(24));
            redirect_to('/login.php','비밀번호를 재설정했습니다. 새 비밀번호로 로그인해 주세요. 이전 복구코드는 만료됩니다.');
        } catch (RecoveryProblem $ex) {
            $errors=$ex->errors; http_response_code($ex->httpStatus);
            audit('password_recovery','denied',['reason'=>$ex->reason,'http_status'=>$ex->httpStatus]);
        }
    } else { $errors=['username'=>'화면의 버튼을 이용해 주세요.']; http_response_code(422); }
}
header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer');
page_header('질문으로 비밀번호 찾기');
?>
<main id="main" class="login-section container"><section class="login-intro"><span class="eyebrow">RECOVER MY HANEUL</span><h1>질문에 답하고<br>비밀번호를 찾으세요.</h1><p>회원가입 또는 내 정보에서 미리 설정한 질문과 답변을 사용합니다.</p><div class="info-box"><h2>이용 전 확인</h2><p>질문이 설정되지 않은 계정은 미리 발급받은 복구코드로 복구할 수 있습니다.</p><p>답변이 여러 차례 틀리면 잠시 이용이 제한됩니다.</p></div><a class="inline-link" href="/recover.php">복구코드로 찾기 →</a></section>
<section class="login-card"><div class="login-card-title"><?=icon('shield',30)?><h2>질문으로 비밀번호 찾기</h2><p>일반 회원 아이디를 입력해 주세요.</p></div>
<?php if($errors):?><div class="form-error" role="alert"><ul><?php foreach($errors as $field=>$message):?><li><a href="#<?=e($field)?>"><?=e($message)?></a></li><?php endforeach;?></ul></div><?php endif;?>
<form class="service-form" method="post" action="/recover-question.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="find"><label for="username">아이디</label><input id="username" name="username" type="text" maxlength="30" autocomplete="username" required value="<?=e($username)?>"><button class="button button-outline" type="submit">질문 확인</button></form>
<?php if($question!==null):?><hr><form class="service-form" method="post" action="/recover-question.php"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="reset"><input type="hidden" name="username" value="<?=e($username)?>"><p><strong>질문:</strong> <?=e(recovery_questions()[$question])?></p>
<label for="question_answer">답변</label><input id="question_answer" name="question_answer" type="password" maxlength="100" autocomplete="off" required><small>설정할 때와 동일하게 입력해 주세요.</small>
<label for="new_password">새 비밀번호</label><input id="new_password" name="new_password" type="password" minlength="10" maxlength="72" autocomplete="new-password" required><small>공백 없이 영문과 숫자를 포함해 10~72자로 입력해 주세요.</small>
<label for="new_password_confirmation">새 비밀번호 확인</label><input id="new_password_confirmation" name="new_password_confirmation" type="password" minlength="10" maxlength="72" autocomplete="new-password" required><button class="button full-width" type="submit">새 비밀번호 설정</button></form><?php endif;?></section></main><?php page_footer(); ?>
