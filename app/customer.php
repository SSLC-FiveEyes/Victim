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
function ticket_categories(): array { return ['시설 불편'=>1,'주차·교통'=>2,'이용 문의'=>2]; }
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
