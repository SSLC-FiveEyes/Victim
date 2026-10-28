CREATE TABLE IF NOT EXISTS parking_zones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    offer_id INT NOT NULL UNIQUE,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    directions VARCHAR(500) NOT NULL,
    capacity INT UNSIGNED NOT NULL,
    daily_cap INT UNSIGNED NOT NULL,
    FOREIGN KEY (offer_id) REFERENCES service_offers(id),
    CHECK (capacity > 0)
);

CREATE TABLE IF NOT EXISTS parking_slots (
    zone_id INT NOT NULL,
    starts_at DATETIME NOT NULL,
    reserved INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (zone_id, starts_at),
    FOREIGN KEY (zone_id) REFERENCES parking_zones(id)
);

CREATE TABLE IF NOT EXISTS parking_bookings (
    reservation_id INT PRIMARY KEY,
    user_id INT NOT NULL,
    zone_id INT NOT NULL,
    entry_at DATETIME NOT NULL,
    exit_at DATETIME NOT NULL,
    vehicle_type ENUM('standard','compact') NOT NULL,
    estimated_fee INT UNSIGNED NOT NULL,
    tariff_version VARCHAR(50) NOT NULL,
    status ENUM('CONFIRMED','CANCELLED') NOT NULL DEFAULT 'CONFIRMED',
    request_key CHAR(64) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    UNIQUE KEY uq_parking_request (user_id, request_key),
    INDEX idx_parking_period (zone_id, entry_at, exit_at, status),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (zone_id) REFERENCES parking_zones(id),
    CHECK (entry_at < exit_at)
);

CREATE TABLE IF NOT EXISTS parking_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    actor_id INT NOT NULL,
    previous_status VARCHAR(30) NULL,
    new_status VARCHAR(30) NOT NULL,
    request_id CHAR(24) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_parking_history (reservation_id, id),
    FOREIGN KEY (reservation_id) REFERENCES parking_bookings(reservation_id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
);
