<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/config/database.php';
require_once dirname(__DIR__) . '/app/auth/session.php';

start_app_session();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare(
        'SELECT u.*, c.contract_status
         FROM users u
         LEFT JOIN companies c ON u.company_id = c.id
         WHERE u.username = ?
         LIMIT 1'
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $allowed = $user
        && $user['account_status'] !== 'DISABLED'
        && (
            $user['role'] !== 'CONTRACTOR'
            || $user['contract_status'] === 'ACTIVE'
        );

    if ($allowed && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];

        header('Location: /portal/', true, 303);
        exit;
    }

    $error = '아이디 또는 비밀번호를 확인해주세요.';
}
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>로그인 | 가상 공항시설공사</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .login-wrap {
            max-width: 430px;
            margin: 80px auto;
            padding: 36px;
            border: 1px solid #ddd;
            border-radius: 12px;
        }
        .login-wrap label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }
        .login-wrap input {
            display: block;
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #bbb;
            border-radius: 5px;
        }
        .login-wrap button {
            width: 100%;
            margin-top: 24px;
            padding: 14px;
            background: #a20d41;
            color: white;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }
        .error { color: #b00020; }
    </style>
</head>
<body>
    <header class="site-header">
        <h1>가상 공항시설공사</h1>
        <a href="/">홈페이지</a>
    </header>

    <main class="login-wrap">
        <h2>협력업무 포털 로그인</h2>
        <p>시설 유지보수 업무관리 시스템</p>

        <?php if ($error !== ''): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post">
            <label for="username">아이디</label>
            <input id="username" name="username" autocomplete="username" required>

            <label for="password">비밀번호</label>
            <input id="password" name="password" type="password"
                   autocomplete="current-password" required>

            <button type="submit">로그인</button>
        </form>
    </main>
</body>
</html>