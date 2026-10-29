<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { exit(1); }
require_once dirname(__DIR__).'/app/customer.php';

// A dedicated disabled account is the sole owner of these original public examples.
// Never claim an independently created account or overwrite a ticket.
$ownerKey='customer-voice-owner-v1';$username='system_voice_seed_disabled';
$examples=[
 ['voice-v1-parking','주차·교통','주차장 이용 전 무엇을 확인하면 좋을까요?','여객터미널 가까운 주차장을 이용하려고 합니다. 입차 전에 확인할 안내가 궁금합니다.','주차 안내에서 공항별 구역과 보행 동선, 이용 조건을 확인하실 수 있습니다. 현장 표지에 따라 이동해 주세요.','2026-10-21 09:00:00','2026-10-22 10:00:00'],
 ['voice-v1-family','이용 문의','가족휴게공간은 어떻게 찾아볼 수 있나요?','어린이와 함께 공항에 방문할 예정입니다. 가족휴게공간의 위치와 이용 안내를 어디에서 볼 수 있나요?','공항이용의 편의시설 안내에서 가족휴게공간의 위치와 운영 안내를 확인해 주세요. 방문 전 현장 안내도 함께 살펴봐 주세요.','2026-10-20 10:00:00','2026-10-21 11:00:00'],
 ['voice-v1-access','시설 불편','승강기 이용 안내 표지를 더 쉽게 볼 수 있으면 좋겠습니다','터미널을 처음 이용할 때 승강기 방향을 찾기 쉽도록 안내를 조금 더 눈에 띄게 표시해 주시면 좋겠습니다.','이동 동선의 안내표지 위치와 읽기 쉬운 표현을 살펴보겠습니다. 도움이 필요하신 경우 현장 안내 직원에게 말씀해 주세요.','2026-10-19 11:00:00','2026-10-20 13:00:00'],
 ['voice-v1-material','공개자료 문의','공항 안내서를 내려받을 수 있나요?','공항 방문 전에 이용 안내 자료를 읽고 싶은데, 어디에서 찾아볼 수 있나요?','뉴스·소식의 간행물에서 공항 이용 안내서와 관련 자료의 상세 내용을 확인하고 PDF를 내려받을 수 있습니다.','2026-10-18 09:30:00','2026-10-19 10:30:00'],
];
$pdo=db();if((int)query('SELECT GET_LOCK(?,30)',['airport-customer-voice-seed'])->fetchColumn()!==1)throw new RuntimeException('Unable to obtain voice seed lock');
$imported=0;$skipped=0;$collisions=0;
function voice_seed_assert_owner(int $owner,string $username): void {
 $row=query('SELECT id,username,role,account_status,department_id,company_id FROM users WHERE id=? FOR UPDATE',[$owner])->fetch();
 if(!$row || $row['username']!==$username || $row['role']!=='VISITOR' || $row['account_status']!=='DISABLED' || $row['department_id']!==null || $row['company_id']!==null || query('SELECT 1 FROM granted_permissions WHERE user_id=? LIMIT 1',[$owner])->fetchColumn()) {
  throw new RuntimeException('Seed owner is missing or no longer a disabled, unprivileged account; no examples were added');
 }
}
try {
 foreach($examples as $ex) { if(!isset(ticket_categories()[$ex[1]]) || !query('SELECT 1 FROM departments WHERE id=?',[ticket_categories()[$ex[1]]])->fetchColumn())throw new RuntimeException('Missing customer voice department'); }
 $pdo->beginTransaction();
 try {
  $owner=query('SELECT owner_user_id FROM customer_voice_seed_owners WHERE seed_key=? FOR UPDATE',[$ownerKey])->fetchColumn();
  if($owner===false) {
   // A pre-existing username is never proof of ownership.
   if(query('SELECT 1 FROM users WHERE username=?',[$username])->fetchColumn()) { $pdo->rollBack();echo "Customer voice examples: owner username collision; existing account preserved.\n";return; }
   $randomSecret=bin2hex(random_bytes(32));$hash=password_hash($randomSecret,PASSWORD_DEFAULT);unset($randomSecret);
   query("INSERT INTO users(username,password_hash,full_name,role,account_status) VALUES(?,?,?,'VISITOR','DISABLED')",[$username,$hash,'고객의 소리 자료']);
   $owner=(int)$pdo->lastInsertId();
   query('INSERT INTO customer_voice_seed_owners(seed_key,owner_user_id) VALUES(?,?)',[$ownerKey,$owner]);
  }
  $owner=(int)$owner;
  voice_seed_assert_owner($owner,$username);
  $pdo->commit();
 } catch(Throwable $error) { if($pdo->inTransaction())$pdo->rollBack();throw $error; }
 foreach($examples as [$key,$category,$title,$body,$reply,$created,$answered]) {
  $pdo->beginTransaction();
  try {
   voice_seed_assert_owner($owner,$username);
   if(query('SELECT 1 FROM customer_voice_seed_records WHERE seed_key=? FOR UPDATE',[$key])->fetchColumn()) {$pdo->commit();$skipped++;continue;}
   if(query('SELECT 1 FROM customer_tickets WHERE BINARY title=BINARY ? LIMIT 1 FOR UPDATE',[$title])->fetchColumn()) {$pdo->commit();$collisions++;continue;}
   query("INSERT INTO customer_tickets(user_id,department_id,category,title,body,status,reply,answered_at,created_at,is_public) VALUES(?,?,?,?,?,'ANSWERED',?,?,?,1)",[$owner,ticket_categories()[$category],$category,$title,$body,$reply,$answered,$created]);
   $ticketId=(int)$pdo->lastInsertId();
   query('INSERT INTO customer_voice_seed_records(seed_key,owner_user_id,ticket_id) VALUES(?,?,?)',[$key,$owner,$ticketId]);
   $pdo->commit();$imported++;
  } catch(Throwable $error) {if($pdo->inTransaction())$pdo->rollBack();throw $error;}
 }
} finally {query('SELECT RELEASE_LOCK(?)',['airport-customer-voice-seed']);}
echo "Customer voice examples: {$imported} imported, {$skipped} already applied, {$collisions} title collisions preserved.\n";
