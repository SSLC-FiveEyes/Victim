#!/bin/sh
set -eu
mkdir -p storage/logs storage/documents storage/public-content storage/public-post-files storage/public-videos storage/sessions storage/customer-ticket-files storage/mock-sms
chown -R www-data:www-data storage
chmod 700 storage/mock-sms
php scripts/migrate.php
if [ "${AIRPORT_AUTO_SEED:-0}" = 1 ]; then
    # Import guides only on a completely empty, freshly migrated database.
    # Existing installations require the explicit preview/apply workflow.
    if php scripts/site-guides-is-fresh.php; then
        php scripts/sync-site-guides.php --apply
    else
        fresh_check_status=$?
        if [ "$fresh_check_status" -ne 1 ]; then exit "$fresh_check_status"; fi
    fi
    php database/seed.php
    php database/seed_portal.php
    php database/seed_public.php
    php database/seed_customer_voice.php
    php database/seed_catalog.php
    php scripts/sync-post-editorial-2026-10-29.php --apply
    php database/seed_news_posts.php
    php database/seed_parking.php
    php database/seed_public_content.php
    php database/seed_news_publications.php
    php database/seed_news_photos.php
    php database/seed_management_guides.php
    php database/seed_support_guides.php
    php database/seed_participation_resources.php
    php database/seed_usage_resources.php
    php database/seed_facility_guides.php
    php database/seed_new_open_datasets.php
    php scripts/sync-open-data-posts-2026-10-29.php --apply
    php database/seed_news_videos.php
    php database/seed_post_attachments.php
    php database/seed_news_post_attachments.php
fi
chown -R www-data:www-data storage
exec docker-php-entrypoint "$@"
