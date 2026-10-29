-- Public post files are distinct from partner documents and survive post title changes.
CREATE TABLE IF NOT EXISTS public_post_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL UNIQUE,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_public_post_files_post FOREIGN KEY (post_id) REFERENCES public_posts(id) ON DELETE CASCADE,
    INDEX idx_public_post_files_post (post_id, id)
);

-- Markers are intentionally independent of files, so a removed seed file is not resurrected on restart.
CREATE TABLE IF NOT EXISTS public_post_file_seed_markers (
    seed_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
