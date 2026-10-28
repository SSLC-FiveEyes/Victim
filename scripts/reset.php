<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli' || ($argv[1]??'')!=='--confirm-demo-reset') { fwrite(STDERR,"Usage: php scripts/reset.php --confirm-demo-reset\nResets this application's demo data; keeps logs.\n"); exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
if((getenv('AIRPORT_DB_NAME')?:'airport_portal')!=='airport_portal') { throw new RuntimeException('Only the airport_portal demo database can be reset.'); }
$pdo=db(); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
try { foreach(['parking_history','parking_bookings','parking_slots','parking_zones','dataset_records','dataset_catalog','reservations','service_offers','customer_tickets','public_posts','approval_history','job_reports','documents','job_assignments','granted_permissions','jobs','facilities','users','companies','departments','notices'] as $table) { $pdo->exec('TRUNCATE TABLE '.$table); } }
finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
foreach(glob(APP_ROOT.'/storage/documents/*') as $file) { if(is_file($file)) { unlink($file); } }
foreach(glob(APP_ROOT.'/storage/sessions/*') as $file) { if(is_file($file)) { unlink($file); } }
require dirname(__DIR__).'/database/seed.php';
require dirname(__DIR__).'/database/seed_portal.php';
require dirname(__DIR__).'/database/seed_public.php';
require dirname(__DIR__).'/database/seed_catalog.php';
require dirname(__DIR__).'/database/seed_parking.php';
echo "Demo data and sessions reset; audit and access logs retained.\n";
