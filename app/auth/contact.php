<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap.php';

final class ContactProblem extends RuntimeException {
    public function __construct(public readonly array $errors) { parent::__construct('Invalid fictional contact information'); }
}
function contact_values(array $input): array {
    $result=[];
    foreach (['email','phone','postal_code','address','address_detail'] as $key) {
        $result[$key]=is_string($input[$key]??null)?trim($input[$key]):'';
    }
    return $result;
}
function contact_validate(array $input): array {
    $v=contact_values($input); $errors=[];
    if (strlen($v['email'])>254 || !filter_var($v['email'],FILTER_VALIDATE_EMAIL) || !preg_match('/\.example\z/i',$v['email'])) {
        $errors['email']='이메일을 visitor@haneul.example 형식으로 입력해 주세요.';
    }
    if (!preg_match('/\A010-0000-[0-9]{4}\z/',$v['phone'])) { $errors['phone']='휴대전화 번호를 010-0000-1234 형식으로 입력해 주세요.'; }
    if ($v['postal_code']!=='00000') { $errors['postal_code']='우편번호는 00000을 입력해 주세요.'; }
    foreach (['address'=>[2,200],'address_detail'=>[0,100]] as $key=>[$min,$max]) {
        if (!mb_check_encoding($v[$key],'UTF-8') || mb_strlen($v[$key])<$min || mb_strlen($v[$key])>$max || preg_match('/[\x00-\x1f\x7f]/',$v[$key])) {
            $errors[$key]=$key==='address'?'주소를 2~200자로 입력해 주세요.':'상세주소는 100자 이내로 입력해 주세요.';
        }
    }
    if ($errors) { throw new ContactProblem($errors); }
    return $v;
}
function contact_fields(array $values, array $errors=[]): void { ?>
<label for="email">이메일</label><input id="email" name="email" type="email" maxlength="254" autocomplete="off" required value="<?=e($values['email']??'')?>" placeholder="visitor@haneul.example"><small>예: visitor@haneul.example</small><?php if(isset($errors['email'])):?><p class="form-error"><?=e($errors['email'])?></p><?php endif;?>
<label for="phone">휴대전화</label><input id="phone" name="phone" type="tel" maxlength="13" autocomplete="off" required value="<?=e($values['phone']??'')?>" placeholder="010-0000-1234"><small>형식: 010-0000-XXXX</small><?php if(isset($errors['phone'])):?><p class="form-error"><?=e($errors['phone'])?></p><?php endif;?>
<label for="postal_code">우편번호</label><input id="postal_code" name="postal_code" type="text" inputmode="numeric" maxlength="5" autocomplete="off" required value="<?=e($values['postal_code']??'')?>" placeholder="00000"><small>00000을 입력하세요. 주소 검색은 지원하지 않습니다.</small><?php if(isset($errors['postal_code'])):?><p class="form-error"><?=e($errors['postal_code'])?></p><?php endif;?>
<label for="address">주소</label><input id="address" name="address" type="text" maxlength="200" autocomplete="off" required value="<?=e($values['address']??'')?>" placeholder="하늘시 공항로 10"><small>주소를 직접 입력해 주세요.</small><?php if(isset($errors['address'])):?><p class="form-error"><?=e($errors['address'])?></p><?php endif;?>
<label for="address_detail">상세주소 (선택)</label><input id="address_detail" name="address_detail" type="text" maxlength="100" autocomplete="off" value="<?=e($values['address_detail']??'')?>" placeholder="101동 202호"><?php if(isset($errors['address_detail'])):?><p class="form-error"><?=e($errors['address_detail'])?></p><?php endif;?>
<?php }
