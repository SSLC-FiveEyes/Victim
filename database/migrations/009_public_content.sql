CREATE TABLE IF NOT EXISTS public_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seed_key VARCHAR(100) NULL UNIQUE,
    kind ENUM('publication','photo','notice','press','form') NOT NULL,
    category VARCHAR(80) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    published_on DATE NOT NULL,
    is_published BOOLEAN NOT NULL DEFAULT FALSE,
    created_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_public_content_list (kind, is_published, published_on, id)
);

CREATE TABLE IF NOT EXISTS public_content_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    purpose ENUM('cover','attachment') NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL UNIQUE,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (content_id) REFERENCES public_content(id) ON DELETE CASCADE,
    UNIQUE KEY uq_public_content_purpose (content_id, purpose)
);

-- 기존 교육용 DB에는 지정된 운영지원 계정에만 추가한다. 다른 계정은 변경하지 않는다.
INSERT IGNORE INTO granted_permissions(user_id,department_id,permission_code)
SELECT id,department_id,'PUBLIC_CONTENT_MANAGE' FROM users
WHERE username='staff02' AND role='STAFF' AND account_status='ACTIVE' AND department_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS public_content_seed_markers (
    seed_key VARCHAR(100) PRIMARY KEY,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
