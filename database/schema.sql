CREATE DATABASE IF NOT EXISTS course_commons_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE course_commons_v2;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(8,2) NOT NULL CHECK (price >= 0),
    status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id),
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS materials (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    kind ENUM('video','pdf','exercise','notes') NOT NULL,
    content TEXT NOT NULL,
    is_preview BOOLEAN NOT NULL DEFAULT FALSE,
    position INT UNSIGNED NOT NULL DEFAULT 1,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS cart_items (
    buyer_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (buyer_id, course_id),
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS purchases (
    buyer_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    price_paid DECIMAL(8,2) NOT NULL CHECK (price_paid >= 0),
    purchased_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, course_id),
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);
CREATE TABLE IF NOT EXISTS admins (
    user_id INT UNSIGNED PRIMARY KEY,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Workspace upgrades for existing and new XAMPP installations (MariaDB).
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar MEDIUMBLOB NULL,
    ADD COLUMN IF NOT EXISTS suspended TINYINT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS session_version INT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS moderated TINYINT NOT NULL DEFAULT 0;
ALTER TABLE purchases
    ADD COLUMN IF NOT EXISTS receipt CHAR(16) NULL,
    ADD COLUMN IF NOT EXISTS title_at_purchase VARCHAR(150) NULL,
    ADD COLUMN IF NOT EXISTS original_price DECIMAL(8,2) NULL,
    ADD COLUMN IF NOT EXISTS discount_code VARCHAR(24) NULL,
    ADD INDEX IF NOT EXISTS receipt_lookup (buyer_id,receipt),
    ADD INDEX IF NOT EXISTS sales_date (purchased_at);
CREATE TABLE IF NOT EXISTS coupons (
    code VARCHAR(24) PRIMARY KEY,
    percent_off TINYINT UNSIGNED NOT NULL CHECK (percent_off BETWEEN 1 AND 100),
    active TINYINT NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS login_limits (
    fingerprint CHAR(64) PRIMARY KEY,
    attempts INT NOT NULL,
    started DATETIME NOT NULL
);
