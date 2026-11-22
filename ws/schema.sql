DROP database IF EXISTS omnishelf_db;
CREATE DATABASE IF NOT EXISTS omnishelf_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE omnishelf_db;

-- ==========================================
-- 1. TABEL USERS
-- ==========================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    avatar_url VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    preferences TEXT NOT NULL, -- Disimpan JSON string dari backend saat register
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ==========================================
-- 2. TABEL FOLLOWERS (Many-to-Many Self-Referencing)
-- id_user1 = yang mengikuti (follower)
-- id_user2 = yang diikuti (following)
-- ==========================================
CREATE TABLE followers (
    id_user1 INT NOT NULL,
    id_user2 INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_user1, id_user2),
    INDEX idx_followers_user2 (id_user2),
    FOREIGN KEY (id_user1) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user2) REFERENCES users(id) ON DELETE CASCADE,
    CHECK (id_user1 <> id_user2)
) ENGINE=InnoDB;

-- ==========================================
-- 3. TABEL GENRES
-- ==========================================
CREATE TABLE genres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ==========================================
-- 4. TABEL MEDIA_ITEMS
-- ==========================================
CREATE TABLE media_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    type ENUM('movie', 'book', 'music', 'game') NOT NULL,
    creator TEXT NOT NULL,
    release_year SMALLINT NOT NULL,
    metadata TEXT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    cover_url VARCHAR(255) NOT NULL,
    rating_sum INT NOT NULL DEFAULT 0,
    rating_count INT NOT NULL DEFAULT 0,
    avg_rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_media_type (type),
    INDEX idx_media_avg_rating (avg_rating)
) ENGINE=InnoDB;

-- ==========================================
-- 5. TABEL GENRES_MEDIA (Many-to-Many Genres <-> Media_items)
-- ==========================================
CREATE TABLE genres_media (
    genre_id INT NOT NULL,
    media_items_id INT NOT NULL,

    PRIMARY KEY (genre_id, media_items_id),
    INDEX idx_gm_media (media_items_id),
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE,
    FOREIGN KEY (media_items_id) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 6. TABEL REVIEWS
-- ==========================================
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT NOT NULL,
    id_media INT NOT NULL,
    rating TINYINT NOT NULL,
    comment TEXT DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unique_user_media_review (id_user, id_media),
    INDEX idx_reviews_media_updated (id_media, updated_at),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_media) REFERENCES media_items(id) ON DELETE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ==========================================
-- 7. TABEL SHELF (Many-to-Many Users <-> Media_items)
-- ==========================================
CREATE TABLE shelf (
    id_user INT NOT NULL,
    id_media INT NOT NULL,
    status ENUM('wishlist', 'in_progress', 'completed') NOT NULL DEFAULT 'wishlist',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,

    PRIMARY KEY (id_user, id_media),
    INDEX idx_shelf_user_status (id_user, status),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_media) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;