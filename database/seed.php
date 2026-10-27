<?php
declare(strict_types=1);

/*
 * 교육용 데이터 초기 생성 프로그램
 * 실행 위치: Ubuntu CLI
 * 실행 조건: 비어 있는 프로젝트 DB
 */

$password = getenv('AIRPORT_DB_PASSWORD');

if (!$password) {
    exit("AIRPORT_DB_PASSWORD 환경변수가 필요합니다.\n");
}

$pdo = new PDO(
    'mysql:host=localhost;dbname=airport_portal;charset=utf8mb4',
    'airport_app',
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

$existing = (int)$pdo->query(
    'SELECT COUNT(*) FROM users'
)->fetchColumn();

if ($existing !== 0) {
    exit("사용자 데이터가 이미 존재합니다. 변경 없이 중단합니다.\n");
}

$pdo->beginTransaction();

try {
    // 부서
    $departments = [
        [1, '시설관리팀'],
        [2, '운영지원팀'],
        [3, '안전관리팀']
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO departments (id, name) VALUES (?, ?)'
    );

    foreach ($departments as $row) {
        $stmt->execute($row);
    }

    // 협력업체
    $companies = [
        [1, '가상 협력업체 A', 'ACTIVE'],
        [2, '가상 협력업체 B', 'ACTIVE'],
        [3, '가상 계약종료 업체 C', 'EXPIRED']
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO companies (id, name, contract_status)
         VALUES (?, ?, ?)'
    );

    foreach ($companies as $row) {
        $stmt->execute($row);
    }

    // 교육용 초기 비밀번호 (PHP 해시로 저장)
    $hash = password_hash('LabDemo!2026', PASSWORD_DEFAULT);

    $users = [
        [1, 'staff01', '시설관리 담당자', 'STAFF', 1, null, 'ACTIVE'],
        [2, 'staff02', '운영지원 담당자', 'STAFF', 2, null, 'ACTIVE'],
        [3, 'moved01', '부서 이동 담당자', 'STAFF', 3, null, 'TRANSFERRED'],
        [4, 'company_a', '협력업체 A 담당자', 'CONTRACTOR', null, 1, 'ACTIVE'],
        [5, 'company_b', '협력업체 B 담당자', 'CONTRACTOR', null, 2, 'ACTIVE'],
        [6, 'company_c', '계약 종료 업체 담당자', 'CONTRACTOR', null, 3, 'DISABLED']
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO users
        (id, username, password_hash, full_name, role,
         department_id, company_id, account_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($users as $u) {
        $stmt->execute([
            $u[0], $u[1], $hash, $u[2],
            $u[3], $u[4], $u[5], $u[6]
        ]);
    }

    // 시설
    $facilities = [
        [1, '제1터미널 조명', 'LIGHTING', 1],
        [2, '제1터미널 안내표지', 'SIGNAGE', 1],
        [3, '제2터미널 편의시설', 'AMENITY', 1],
        [4, '공용 휴게구역', 'AMENITY', 2],
        [5, '종합 안내시설', 'SIGNAGE', 2],
        [6, '안전 점검시설', 'SAFETY', 3]
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO facilities
         (id, name, facility_type, department_id)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($facilities as $row) {
        $stmt->execute($row);
    }

    // 유지보수 작업 25건
    $jobStmt = $pdo->prepare(
        'INSERT INTO jobs
         (id, facility_id, created_by, title, description, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $assignStmt = $pdo->prepare(
        'INSERT INTO job_assignments
         (job_id, company_id, assigned_by)
         VALUES (?, ?, ?)'
    );

    $statuses = [
        'ASSIGNED',
        'ASSIGNED',
        'SUBMITTED',
        'APPROVED',
        'REJECTED'
    ];

    for ($i = 1; $i <= 25; $i++) {
        $facilityId = (($i - 1) % 5) + 1;
        $creator = $facilityId <= 3 ? 1 : 2;
        $status = $i <= 20
            ? $statuses[($i - 1) % 5]
            : 'REGISTERED';

        $jobStmt->execute([
            $i,
            $facilityId,
            $creator,
            sprintf('가상 시설 유지보수 작업 %02d', $i),
            sprintf('교육용 시설 점검 및 보수 요청 %02d', $i),
            $status
        ]);

        if ($i <= 20) {
            $companyId = $i % 2 === 1 ? 1 : 2;

            $assignStmt->execute([
                $i,
                $companyId,
                $creator
            ]);
        }
    }

    // 부서 이동 전 승인 권한이 남아 있는 상태
    $stmt = $pdo->prepare(
        'INSERT INTO granted_permissions
         (user_id, department_id, permission_code)
         VALUES (?, ?, ?)'
    );

    $stmt->execute([1, 1, 'JOB_APPROVE']);
    $stmt->execute([2, 2, 'JOB_APPROVE']);
    $stmt->execute([3, 1, 'JOB_APPROVE']);
    $stmt->execute([3, 3, 'JOB_APPROVE']);

    $pdo->commit();

    echo "가상 데이터 생성 완료\n";
    echo "사용자: 6명\n";
    echo "작업: 25건\n";
    echo "업체 배정: 20건\n";

} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "데이터 생성 실패: " . $e->getMessage() . "\n");
    exit(1);
}