ALTER TABLE jobs
    ADD COLUMN project_ref VARCHAR(50) NULL AFTER title,
    ADD COLUMN due_at DATETIME NULL AFTER description,
    ADD COLUMN handover_status ENUM('NOT_REQUIRED','IN_PROGRESS','PENDING_ARCHIVE','COMPLETED') NOT NULL DEFAULT 'NOT_REQUIRED' AFTER status;

CREATE TABLE IF NOT EXISTS job_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    actor_id INT NOT NULL,
    update_type ENUM('ASSIGNMENT','REPORT','REVIEW','HANDOVER','ARCHIVE','NOTE') NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id),
    FOREIGN KEY (actor_id) REFERENCES users(id),
    INDEX idx_job_updates_job_created (job_id, created_at)
);
