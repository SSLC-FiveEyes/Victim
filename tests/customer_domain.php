<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/customer.php';
$checks=0;
function customer_check(bool $condition,string $label): void {
    global $checks;
    if(!$condition) { throw new RuntimeException($label); }
    $checks++;
}
$values=ticket_form_values(['category'=>'이용 문의','title'=>'  합성 문의 제목  ','body'=>"첫 줄\n둘째 줄"]);
customer_check(ticket_form_errors($values)===[],'Valid inquiry passes without database access');
customer_check(ticket_categories()['공개자료 문의']===2 && ticket_form_errors(ticket_form_values(['category'=>'공개자료 문의','title'=>'목록 이용 문의','body'=>'자료를 찾고 있습니다.']))===[],'Public data questions are routed to operating support');
customer_check($values['title']==='합성 문의 제목' && $values['body']==="첫 줄\n둘째 줄",'Re-render values preserve meaningful input and line breaks');
customer_check($values['visibility']==='private','Existing clients default to private visibility');
customer_check(ticket_form_errors(ticket_form_values(['category'=>'이용 문의','title'=>'공개 문의','body'=>'내용','visibility'=>'public']))===[],'Public visibility is accepted');
customer_check(isset(ticket_form_errors(ticket_form_values(['category'=>'이용 문의','title'=>'문의','body'=>'내용','visibility'=>'invalid']))['visibility']),'Unknown visibility is rejected');
$values=ticket_form_values(['category'=>'이용 문의','title'=>'남겨야 하는 제목','body'=>'']);
customer_check(isset(ticket_form_errors($values)['body']) && $values['title']==='남겨야 하는 제목','Missing body does not discard the entered title');
$values=ticket_form_values(['category'=>['시설 불편'],'title'=>['제목'],'body'=>['내용']]);
customer_check(count(ticket_form_errors($values))===3,'Non-text form fields are rejected safely');
$values=ticket_form_values(['category'=>'이용 문의','title'=>str_repeat('가',201),'body'=>str_repeat('나',5001)]);
customer_check(isset(ticket_form_errors($values)['title'],ticket_form_errors($values)['body']),'Server validates both documented length limits');
$values=ticket_form_values(['category'=>'없는 분야','title'=>'합성 문의','body'=>'합성 내용']);
customer_check(isset(ticket_form_errors($values)['category']),'Unknown category cannot choose an arbitrary department');
$filters=ticket_list_filters(['q'=>' HCS-0001 ','status'=>'ANSWERED','page'=>'2']);
customer_check($filters===['q'=>'HCS-0001','status'=>'ANSWERED','page'=>2],'Valid list filters retain the requested number, state and page');
customer_check(ticket_list_filters(['q'=>['x'],'status'=>['ANSWERED'],'page'=>'-1'])===['q'=>'','status'=>'','page'=>1],'Malformed filters cannot create SQL structure');
customer_check(mb_strlen(ticket_list_filters(['q'=>str_repeat('가',101)])['q'])===100,'Search input is bounded');
$ticket=['id'=>7,'user_id'=>101,'department_id'=>2];
customer_check(ticket_scope(['role'=>'VISITOR','id'=>101],$ticket),'Owner can access inquiry');
customer_check(!ticket_scope(['role'=>'VISITOR','id'=>102],$ticket),'Other visitor cannot access inquiry');
customer_check(ticket_scope(['role'=>'STAFF','department_id'=>2],$ticket),'Current department retains access');
customer_check(!ticket_scope(['role'=>'STAFF','department_id'=>1],$ticket),'Other department remains out of scope');
customer_check(!ticket_scope(['role'=>'CONTRACTOR','id'=>101],$ticket),'Contractor is not treated as inquiry owner');
$faqText=implode(' ',array_column(customer_faqs(),'answer'));
customer_check(str_contains($faqText,'가상 상품의 신청') && str_contains($faqText,'실제 항공권 발권·결제·주차면 확보는 이루어지지 않습니다'),'FAQ distinguishes supported virtual applications from real transactions');
echo json_encode(['result'=>'passed','checks'=>$checks,'database_access'=>false],JSON_UNESCAPED_UNICODE).PHP_EOL;
