ALTER TABLE users MODIFY role ENUM('STAFF','CONTRACTOR','VISITOR') NOT NULL;

CREATE TABLE IF NOT EXISTS public_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category ENUM('입찰','채용','정보공개') NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    published_on DATE NOT NULL,
    closes_on DATE NULL
);

CREATE TABLE IF NOT EXISTS customer_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    department_id INT NOT NULL,
    category VARCHAR(40) NOT NULL,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('RECEIVED','ANSWERED') NOT NULL DEFAULT 'RECEIVED',
    reply TEXT NULL,
    answered_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    answered_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (answered_by) REFERENCES users(id),
    INDEX idx_tickets_owner (user_id, created_at),
    INDEX idx_tickets_department (department_id, status)
);
