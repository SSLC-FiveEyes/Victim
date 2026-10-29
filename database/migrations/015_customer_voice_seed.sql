-- Markers intentionally survive removal of a seeded account or inquiry.
CREATE TABLE IF NOT EXISTS customer_voice_seed_owners (
 seed_key VARCHAR(100) PRIMARY KEY,
 owner_user_id INT NOT NULL UNIQUE,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS customer_voice_seed_records (
 seed_key VARCHAR(100) PRIMARY KEY,
 owner_user_id INT NOT NULL,
 ticket_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
