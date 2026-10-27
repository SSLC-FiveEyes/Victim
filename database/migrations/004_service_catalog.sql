ALTER TABLE public_posts MODIFY category ENUM('입찰','채용','정보공개','보도자료','경영공시','ESG','안전알리미','공공데이터','사규') NOT NULL;
CREATE TABLE IF NOT EXISTS service_offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(30) NOT NULL,
    title VARCHAR(150) NOT NULL UNIQUE,
    location VARCHAR(150) NOT NULL,
    summary VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price INT UNSIGNED NOT NULL DEFAULT 0,
    capacity INT UNSIGNED NOT NULL DEFAULT 8
);
CREATE TABLE IF NOT EXISTS reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    offer_id INT NOT NULL,
    visit_date DATE NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    status ENUM('REQUESTED','CANCELLED') NOT NULL DEFAULT 'REQUESTED',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (offer_id) REFERENCES service_offers(id),
    INDEX idx_reservation_owner(user_id, id),
    INDEX idx_reservation_capacity(offer_id, visit_date, status)
);
