<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
require_once (getenv('AIRPORT_APP_ROOT') ?: dirname(__DIR__)) . '/app/bootstrap.php';
$manifest = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if (($manifest['suite'] ?? '') !== 'registration-http-v1' || !preg_match('/\A[a-f0-9]{12}\z/', $manifest['run_id'] ?? '')) {
    throw new RuntimeException('A registration fixture manifest is required');
}
$mode = $argv[1] ?? '--cleanup';
function registration_baseline(): array {
    $rows = query('SELECT id,username,password_hash,full_name,role,department_id,company_id,account_status,created_at,email,phone,postal_code,address,address_detail FROM users ORDER BY id')->fetchAll();
    return array_map(static fn(array $r): array => ['id' => (int)$r['id'], 'fingerprint' => hash('sha256', json_encode($r, JSON_THROW_ON_ERROR))], $rows);
}
function registration_counts(): array {
    return ['users' => (int)query('SELECT COUNT(*) FROM users')->fetchColumn(), 'tickets' => (int)query('SELECT COUNT(*) FROM customer_tickets')->fetchColumn(), 'reservations' => (int)query('SELECT COUNT(*) FROM reservations')->fetchColumn()];
}
function registration_preserved(array $baseline): bool {
    $current = array_column(registration_baseline(), 'fingerprint', 'id');
    foreach ($baseline as $row) { if (($current[$row['id']] ?? null) !== $row['fingerprint']) { return false; } }
    return true;
}
if ($mode === '--snapshot') {
    echo json_encode(['db_started_at' => query('SELECT CURRENT_TIMESTAMP')->fetchColumn(), 'users' => registration_baseline(), 'counts' => registration_counts()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit;
}
if (!isset($manifest['baseline']['db_started_at'], $manifest['baseline']['users'])) { throw new RuntimeException('Missing pre-test snapshot'); }
$baselineIds = array_column($manifest['baseline']['users'], 'id');
$fixtures = [];
foreach ($manifest['attempts'] ?? [] as $attempt) {
    $name = strtolower(trim((string)($attempt['username'] ?? '')));
    if (!str_contains($name, 'regt_' . $manifest['run_id']) || strlen($name) > 50) { throw new RuntimeException('Fixture name is outside this exact run'); }
    $user = query('SELECT * FROM users WHERE username=?', [$name])->fetch();
    if (!$user) { continue; }
    if (isset($fixtures[(int)$user['id']])) { continue; }
    if (in_array((int)$user['id'], $baselineIds, true) || $user['username'] !== $name || $user['full_name'] !== ($attempt['display_name'] ?? null) || $user['created_at'] < $manifest['baseline']['db_started_at']) {
        throw new RuntimeException('Refusing an unmatched or pre-existing user');
    }
    $fixtures[(int)$user['id']] = $user;
}
if ($mode === '--inspect') {
    $candidate = $manifest['password_candidate'] ?? null;
    $users = [];
    foreach ($fixtures as $user) {
        $users[] = ['id' => (int)$user['id'], 'username' => $user['username'], 'full_name' => $user['full_name'], 'role' => $user['role'], 'department_id' => $user['department_id'], 'company_id' => $user['company_id'], 'account_status' => $user['account_status'], 'contact_matches' => $user['email']==='visitor@haneul.example' && $user['phone']==='010-0000-1234' && $user['postal_code']==='00000' && $user['address']==='가상 하늘시 공항로 10' && $user['address_detail']==='가상 101동', 'password_matches' => is_string($candidate) && password_verify($candidate, $user['password_hash']), 'password_is_plaintext' => is_string($candidate) && hash_equals($candidate, $user['password_hash'])];
    }
    echo json_encode(['users' => $users, 'baseline_preserved' => registration_preserved($manifest['baseline']['users']), 'counts' => registration_counts()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    exit;
}
if ($mode !== '--cleanup') { throw new RuntimeException('Unsupported fixture operation'); }
$pdo = db(); $removedUsers = []; $removedTickets = []; $removedReservations = [];
$pdo->beginTransaction();
try {
    foreach ($fixtures as $id => $fixture) {
        $locked = query('SELECT * FROM users WHERE id=? FOR UPDATE', [$id])->fetch();
        if (!$locked || $locked['username'] !== $fixture['username'] || $locked['full_name'] !== $fixture['full_name'] || $locked['created_at'] !== $fixture['created_at']) { throw new RuntimeException('Fixture identity changed'); }
        foreach ([['jobs','created_by'],['job_assignments','assigned_by'],['documents','uploaded_by'],['approval_history','actor_id'],['granted_permissions','user_id'],['customer_tickets','answered_by'],['parking_bookings','user_id']] as [$table,$column]) {
            if (query("SELECT 1 FROM $table WHERE $column=? LIMIT 1", [$id])->fetchColumn()) { throw new RuntimeException('Unexpected related work; refusing cleanup'); }
        }
        $tickets = query('SELECT * FROM customer_tickets WHERE user_id=? FOR UPDATE', [$id])->fetchAll();
        foreach ($tickets as $ticket) {
            $record = null;
            foreach ($manifest['tickets'] ?? [] as $expected) { if ((int)$expected['id'] === (int)$ticket['id'] && $expected['username'] === $locked['username']) { $record = $expected; break; } }
            if (!$record || $ticket['title'] !== $record['title'] || $ticket['body'] !== $record['body'] || $ticket['category'] !== $record['category'] || $ticket['created_at'] < $manifest['baseline']['db_started_at'] || $ticket['status'] !== 'RECEIVED' || $ticket['answered_by'] !== null || $ticket['reply'] !== null) { throw new RuntimeException('Unexpected inquiry; refusing cleanup'); }
            query('DELETE FROM customer_tickets WHERE id=? AND user_id=?', [$ticket['id'],$id]); $removedTickets[] = (int)$ticket['id'];
        }
        $reservations = query('SELECT * FROM reservations WHERE user_id=? FOR UPDATE', [$id])->fetchAll();
        foreach ($reservations as $reservation) {
            $record = null;
            foreach ($manifest['reservations'] ?? [] as $expected) { if ((int)$expected['id'] === (int)$reservation['id'] && $expected['username'] === $locked['username']) { $record = $expected; break; } }
            if (!$record || (int)$reservation['offer_id'] !== (int)$record['offer_id'] || $reservation['visit_date'] !== $record['visit_date'] || (int)$reservation['quantity'] !== 1 || $reservation['created_at'] < $manifest['baseline']['db_started_at'] || $reservation['status'] !== 'CANCELLED' || query('SELECT 1 FROM parking_bookings WHERE reservation_id=?', [$reservation['id']])->fetchColumn()) { throw new RuntimeException('Only exact cancelled nonparking fixtures may be removed'); }
            query("DELETE FROM reservations WHERE id=? AND user_id=? AND status='CANCELLED'", [$reservation['id'],$id]); $removedReservations[] = (int)$reservation['id'];
        }
        query('DELETE FROM users WHERE id=? AND username=? AND full_name=?', [$id,$locked['username'],$locked['full_name']]); $removedUsers[] = $id;
    }
    if (!registration_preserved($manifest['baseline']['users'])) { throw new RuntimeException('An existing user changed; rolling back fixture cleanup'); }
    $pdo->commit();
} catch (Throwable $error) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $error; }
audit('registration_test_cleanup', 'success', ['object_type'=>'user','reason'=>'exact_run_identity_and_owned_records','http_status'=>200]);
echo json_encode(['removed_user_ids'=>$removedUsers,'removed_ticket_ids'=>$removedTickets,'removed_reservation_ids'=>$removedReservations,'baseline_preserved'=>registration_preserved($manifest['baseline']['users']),'counts'=>registration_counts(),'logs'=>'retained','auto_increment'=>'not changed'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
