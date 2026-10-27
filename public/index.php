<?php
declare(strict_types=1);

$facilities = [
    ['name' => '제1터미널', 'description' => '터미널 조명 및 안내표지 관리'],
    ['name' => '제2터미널', 'description' => '편의시설 및 공용공간 유지보수'],
    ['name' => '일반시설', 'description' => '공항 부대시설 점검 및 보수'],
];
?>
<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>가상 공항시설공사</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="notice-banner">
        가상 공항시설공사 협력업무 서비스 안내
    </div>

    <header class="site-header">
        <h1>가상 공항시설공사</h1>
        <nav>
            <a href="/">기관소개</a>
            <a href="#facilities">시설안내</a>
            <a href="/portal/">업무지원</a>
            <a href="#notices">공지사항</a>
            <a href="#footer">이용안내</a>
        </nav>
    </header>

    <main>
        <section class="hero">
            <h2>안전하고 편리한 공항시설을 위한 협력</h2>
            <p>시설 점검과 유지보수 업무를 통합 관리합니다.</p>
        </section>

        <section id="facilities" class="facility-grid">
            <?php foreach ($facilities as $facility): ?>
                <article class="facility-card">
                    <h3><?= htmlspecialchars($facility['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($facility['description'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
            <?php endforeach; ?>
        </section>

        <section id="notices" class="notices">
            <h2>공지사항</h2>
            <p>시설관리 협력업무 포털을 준비하고 있습니다.</p>
        </section>
    </main>

    <footer id="footer">
        <p>본 홈페이지는 정보보안 교육을 위한 가상 서비스입니다.</p>
    </footer>
</body>
</html>