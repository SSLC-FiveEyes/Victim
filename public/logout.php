<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/auth/session.php';

start_app_session();

$_SESSION = [];

$params = session_get_cookie_params();

setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);

session_destroy();

header('Location: /', true, 303);
exit;