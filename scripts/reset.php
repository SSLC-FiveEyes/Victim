<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli' || ($argv[1]??'')!=='--confirm-demo-reset') { fwrite(STDERR,"Usage: php scripts/reset.php --confirm-demo-reset\nResets this application's demo data; keeps logs.\n"); exit(1); }
require_once dirname(__DIR__).'/app/bootstrap.php';
if((getenv('AIRPORT_DB_NAME')?:'airport_portal')!=='airport_portal') { throw new RuntimeException('Only the airport_portal demo database can be reset.'); }
$pdo=db(); $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
try { foreach(['customer_voice_seed_records','customer_voice_seed_owners','news_videos','news_video_seed_markers','public_post_files','public_post_file_seed_markers','public_content_files','public_content','public_content_seed_markers','account_recovery_questions','recovery_question_attempts','account_recovery_codes','parking_history','parking_bookings','parking_slots','parking_zones','dataset_records','dataset_catalog','reservations','service_offers','customer_tickets','public_posts','approval_history','job_reports','documents','job_assignments','granted_permissions','jobs','facilities','users','companies','departments','notices'] as $table) { $pdo->exec('TRUNCATE TABLE '.$table); } }
finally { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
foreach(glob(APP_ROOT.'/storage/documents/*') as $file) { if(is_file($file)) { unlink($file); } }
foreach(glob(APP_ROOT.'/storage/public-post-files/*') as $file) { if(is_file($file)) { unlink($file); } }
foreach(glob(APP_ROOT.'/storage/public-content/*') as $file) { if(is_file($file)) { unlink($file); } }
foreach(glob(APP_ROOT.'/storage/public-videos/*') as $file) { if(is_file($file)) { unlink($file); } }
foreach(glob(APP_ROOT.'/storage/sessions/*') as $file) { if(is_file($file)) { unlink($file); } }
require dirname(__DIR__).'/database/seed.php';
require dirname(__DIR__).'/database/seed_portal.php';
require dirname(__DIR__).'/database/seed_public.php';
require dirname(__DIR__).'/database/seed_customer_voice.php';
require dirname(__DIR__).'/database/seed_catalog.php';
passthru('php '.escapeshellarg(dirname(__DIR__).'/scripts/sync-post-editorial-2026-10-29.php').' --apply', $editorialStatus);
if ($editorialStatus !== 0) { throw new RuntimeException('Post editorial seed failed'); }
require dirname(__DIR__).'/database/seed_news_posts.php';
require dirname(__DIR__).'/database/seed_parking.php';
require dirname(__DIR__).'/database/seed_public_content.php';
require dirname(__DIR__).'/database/seed_news_publications.php';
require dirname(__DIR__).'/database/seed_news_photos.php';
require dirname(__DIR__).'/database/seed_management_guides.php';
require dirname(__DIR__).'/database/seed_support_guides.php';
require dirname(__DIR__).'/database/seed_participation_resources.php';
require dirname(__DIR__).'/database/seed_usage_resources.php';
require dirname(__DIR__).'/database/seed_facility_guides.php';
require dirname(__DIR__).'/database/seed_new_open_datasets.php';
passthru('php '.escapeshellarg(dirname(__DIR__).'/scripts/sync-open-data-posts-2026-10-29.php').' --apply', $openDataStatus);
if ($openDataStatus !== 0) { throw new RuntimeException('Open data post update failed'); }
require dirname(__DIR__).'/database/seed_news_videos.php';
require dirname(__DIR__).'/database/seed_post_attachments.php';
require dirname(__DIR__).'/database/seed_news_post_attachments.php';
echo "Demo data and sessions reset; audit and access logs retained.\n";

echo "기존 분야별 안내 원고는 보존했습니다. 필요 시 php scripts/sync-site-guides.php 로 변경을 미리 확인하세요.\n";
