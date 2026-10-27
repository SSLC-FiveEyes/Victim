<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/auth/session.php';

$userId = require_login();
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>업무 포털</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <h1>가상 공항시설공사</h1>
        <a href="/logout.php">로그아웃</a>
    </header>
    <main class="notices">
        <h2>협력업무 포털</h2>
        <p>로그인에 성공했습니다.</p>
        <p>사용자 ID: <?= (int)$userId ?></p>
        <p>업무관리 대시보드를 준비하고 있습니다.</p>
    </main>
</body>
</html>