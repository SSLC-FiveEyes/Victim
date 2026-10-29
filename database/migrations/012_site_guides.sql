-- Structured public guide content; separate from transactional and partner records.
-- A row remains when disabled so future imports never revive a hidden guide.
CREATE TABLE IF NOT EXISTS site_guides (
    topic_key VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    content_json JSON NOT NULL,
    source_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    is_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
