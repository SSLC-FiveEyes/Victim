<?php
require_once dirname(__DIR__).'/app/bootstrap.php';
query('SELECT 1');
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['status'=>'ok','version'=>APP_VERSION]);
