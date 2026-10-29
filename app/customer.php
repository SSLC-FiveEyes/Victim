<?php
require_once __DIR__.'/bootstrap.php';
function customer_user(): array {
    $u=login_required();
    if(!in_array($u['role'],['VISITOR','STAFF'],true)) {
        audit('customer_access','denied',['reason'=>'role','http_status'=>403]);
        abort_page(403,'고객 문의 계정이 필요합니다','일반 이용자 계정으로 고객 문의를 이용해 주세요. 협력업무는 업무지원 포털에서 처리할 수 있습니다.');
    }
    return $u;
}
function ticket_categories(): array { return ['시설 불편'=>1,'주차·교통'=>2,'이용 문의'=>2,'공개자료 문의'=>2]; }
function ticket_scope(array $u, array $ticket): bool {
    return $u['role']==='STAFF'
        ? (int)$u['department_id']===(int)$ticket['department_id']
        : ($u['role']==='VISITOR' && (int)$u['id']===(int)$ticket['user_id']);
}
function require_ticket_scope(array $u,array $ticket): void {
    if(!ticket_scope($u,$ticket)) {
        audit('ticket_view','denied',['object_type'=>'ticket','object_id'=>(int)$ticket['id'],'reason'=>'outside_scope','authz_decision'=>'deny','http_status'=>403]);
        abort_page(403,'접근 권한이 없습니다','본인의 문의 또는 현재 담당 부서의 접수 건만 열람할 수 있습니다.');
    }
}

function ticket_status_label(string $status): string {
    return $status==='ANSWERED' ? '답변 완료' : '접수 완료';
}

function customer_faqs(): array {
    return [
        ['question'=>'공항 안내를 보려면 회원가입이 필요한가요?','answer'=>'공항이용 안내·공지·입찰·채용·공공데이터는 가입 없이 열람합니다. 일반 회원으로 가입·로그인하면 고객 문의와 가상 신청을 이용할 수 있습니다.','links'=>[['일반 회원가입','/register.php'],['공항이용 안내','/airport.php']]],
        ['question'=>'접수한 문의와 답변은 어디에서 확인하나요?','answer'=>'로그인 후 나의 이용내역에서 나의 고객의 소리로 이동하세요. 제목 또는 HCS 접수번호로 검색하고 접수 완료·답변 완료 상태를 선택할 수 있습니다.','links'=>[['나의 문의·답변','/customer/tickets.php']]],
        ['question'=>'문의 내용을 다른 이용자도 볼 수 있나요?','answer'=>'작성할 때 공개 또는 비밀글을 선택할 수 있습니다. 공개 글의 제목·내용과 답변은 누구나 볼 수 있으며, 비밀글은 작성자와 해당 담당 부서만 볼 수 있습니다. 공개 글에는 개인정보를 입력하지 마세요.','links'=>[['고객의 소리 게시판','/customer/board.php']]],
        ['question'=>'문의 접수 후 내용을 고치거나 삭제할 수 있나요?','answer'=>'접수한 내용과 답변은 처리 기록으로 유지하며 현재 직접 수정·삭제 기능은 제공하지 않습니다. 추가 설명은 새 문의에 기존 접수번호를 적어 남겨 주세요.','links'=>[['새 문의 작성','/customer/tickets.php?new=1']]],
        ['question'=>'예약 신청과 결제도 가능한가요?','answer'=>'가상 상품의 신청·본인 내역 조회·취소를 제공합니다. 주차는 입차·출차 시각과 예시 차종을 선택해 가상 접수할 수 있습니다. 실제 항공권 발권·결제·주차면 확보는 이루어지지 않습니다. 공항교실과 회의실은 현재 날짜형 사전 신청입니다.','links'=>[['통합예약','/reservations/'],['나의 신청 내역','/account/reservations.php']]],
        ['question'=>'협력업체 업무는 어디에서 처리하나요?','answer'=>'직원·협력업체는 별도로 발급받은 업무 계정으로 업무지원 포털에 로그인합니다. 일반 회원가입으로 직원·업체 권한이 부여되지는 않습니다.','links'=>[['업무지원 포털','/portal/']]],
    ];
}

function ticket_form_values(array $input): array {
    $values=[];
    foreach(['category'=>40,'title'=>1000,'body'=>20000] as $key=>$maximum) {
        $value=is_string($input[$key]??null)?trim($input[$key]):'';
        $values[$key]=mb_substr($value,0,$maximum);
    }
    // Older clients that do not submit the new field remain private.
    $values['visibility']=array_key_exists('visibility',$input)
        ? (is_string($input['visibility'])?$input['visibility']:'') : 'private';
    return $values;
}

function ticket_form_errors(array $values): array {
    $errors=[];
    if(!isset(ticket_categories()[$values['category']])) { $errors['category']='문의 분야를 선택해 주세요.'; }
    if($values['title']==='') { $errors['title']='제목을 입력해 주세요.'; }
    elseif(mb_strlen($values['title'])>200) { $errors['title']='제목은 200자 이내로 작성해 주세요.'; }
    if($values['body']==='') { $errors['body']='문의 내용을 입력해 주세요.'; }
    elseif(mb_strlen($values['body'])>5000) { $errors['body']='문의 내용은 5,000자 이내로 작성해 주세요.'; }
    if(!in_array($values['visibility']??'private',['private','public'],true)) { $errors['visibility']='공개 여부를 선택해 주세요.'; }
    return $errors;
}

function ticket_list_filters(array $input): array {
    $q=is_string($input['q']??null)?mb_substr(trim($input['q']),0,100):'';
    $status=is_string($input['status']??null)?$input['status']:'';
    if(!in_array($status,['','RECEIVED','ANSWERED'],true)) { $status=''; }
    $page=filter_var($input['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
    return ['q'=>$q,'status'=>$status,'page'=>$page===false?1:$page];
}

function scoped_ticket_list(array $u,array $filters): array {
    // Scope stays outside the optional search expression; neither filters nor pagination widen it.
    $scope=$u['role']==='STAFF'?'department_id=?':'user_id=?';
    $scopeArgs=[$u['role']==='STAFF'?$u['department_id']:$u['id']];
    $counts=query('SELECT status,COUNT(*) n FROM customer_tickets WHERE '.$scope.' GROUP BY status',$scopeArgs)->fetchAll(PDO::FETCH_KEY_PAIR);
    $where=$scope; $args=$scopeArgs;
    if($filters['status']!=='') { $where.=' AND status=?'; $args[]=$filters['status']; }
    if($filters['q']!=='') {
        $escaped=strtr($filters['q'],['='=>'==','%'=>'=%','_'=>'=_']);
        if(preg_match('/^(?:HCS-)?0*([0-9]+)$/i',$filters['q'],$match)) {
            $where.=" AND (title LIKE ? ESCAPE '=' OR id=?)";
            $args[]='%'.$escaped.'%'; $args[]=(int)$match[1];
        } else { $where.=" AND title LIKE ? ESCAPE '='"; $args[]='%'.$escaped.'%'; }
    }
    $total=(int)query('SELECT COUNT(*) FROM customer_tickets WHERE '.$where,$args)->fetchColumn();
    $pages=max(1,(int)ceil($total/10)); $page=min($filters['page'],$pages);
    $offset=($page-1)*10;
    $rows=query('SELECT * FROM customer_tickets WHERE '.$where.' ORDER BY id DESC LIMIT 10 OFFSET '.$offset,$args)->fetchAll();
    return ['rows'=>$rows,'total'=>$total,'counts'=>$counts,'page'=>$page,'pages'=>$pages];
}
