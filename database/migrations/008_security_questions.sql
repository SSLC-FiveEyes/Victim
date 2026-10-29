CREATE TABLE IF NOT EXISTS account_recovery_questions (
    user_id INT PRIMARY KEY,
    question_key VARCHAR(32) CHARACTER SET ascii NOT NULL,
    answer_hash VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS recovery_question_attempts (
    scope_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    window_started DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
