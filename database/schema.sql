CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS restaurant_tables (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    seats TINYINT UNSIGNED NOT NULL,
    state ENUM('active','offline','archived') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_qrs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    mime VARCHAR(30) NOT NULL,
    image MEDIUMBLOB NOT NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    id TINYINT UNSIGNED PRIMARY KEY,
    restaurant_name VARCHAR(100) NOT NULL,
    restaurant_info VARCHAR(500) NOT NULL,
    weekdays VARCHAR(13) NOT NULL,
    opens_at TIME NOT NULL,
    closes_at TIME NOT NULL,
    slot_minutes SMALLINT UNSIGNED NOT NULL,
    deposit DECIMAL(10,2) NOT NULL,
    cancellation_hours TINYINT UNSIGNED NOT NULL,
    active_qr_id INT UNSIGNED NULL,
    FOREIGN KEY (active_qr_id) REFERENCES payment_qrs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    table_id INT UNSIGNED NOT NULL,
    table_name VARCHAR(60) NOT NULL,
    guest_count TINYINT UNSIGNED NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    cancel_by DATETIME NOT NULL,
    deposit DECIMAL(10,2) NOT NULL,
    qr_id INT UNSIGNED NULL,
    status ENUM('payment_due','review','ready','confirmed','cancelled','expired') NOT NULL,
    payment_status ENUM('none','pending','rejected','approved','not_required') NOT NULL,
    hold_until DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    INDEX availability (table_id, starts_at, ends_at, status),
    INDEX user_bookings (user_id, starts_at),
    INDEX status_date (status, starts_at),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id),
    FOREIGN KEY (qr_id) REFERENCES payment_qrs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    status ENUM('pending','rejected','approved') NOT NULL DEFAULT 'pending',
    mime VARCHAR(30) NOT NULL,
    image MEDIUMBLOB NOT NULL,
    note VARCHAR(300) NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by INT UNSIGNED NULL,
    INDEX booking_payments (booking_id, id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings
    (id, restaurant_name, restaurant_info, weekdays, opens_at, closes_at, slot_minutes, deposit, cancellation_hours)
VALUES
    (1, 'บ้านสำรับ', 'ห้องอาหารไทยสำหรับมื้อกลางวันและมื้อเย็น', '1,2,3,4,5,6,7',
    '11:00:00', '21:30:00', 90, 200.00, 2);
