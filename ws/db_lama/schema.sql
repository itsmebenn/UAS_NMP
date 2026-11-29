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
    show_wishlist TINYINT(1) NOT NULL DEFAULT 1,
    show_in_progress TINYINT(1) NOT NULL DEFAULT 1,
    show_completed TINYINT(1) NOT NULL DEFAULT 1,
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
    title VARCHAR(500) NOT NULL,
    type ENUM('movie', 'book', 'music', 'game') NOT NULL,
    creator TEXT NOT NULL,
    release_year SMALLINT NOT NULL,
    metadata TEXT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    poster_url VARCHAR(2048),
    banner_url VARCHAR(2048),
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
    status ENUM('wishlist', 'in_progress', 'finished') NOT NULL DEFAULT 'wishlist',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,

    PRIMARY KEY (id_user, id_media),
    INDEX idx_shelf_user_status (id_user, status),
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (id_media) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 8. TABEL COLLECTIONS
-- ==========================================
CREATE TABLE collections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    user_id INT NOT NULL,
    visibility ENUM('public', 'private') NOT NULL DEFAULT 'private',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_collections_user (user_id),
    INDEX idx_collections_visibility (visibility),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 9. TABEL COLLECTION_ITEMS (Many-to-Many Collections <-> Media_items)
-- ==========================================
CREATE TABLE collection_items (
    collection_id INT NOT NULL,
    media_id INT NOT NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (collection_id, media_id),
    INDEX idx_ci_media (media_id),
    FOREIGN KEY (collection_id) REFERENCES collections(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 10. TABEL PERSONAL_NOTES
-- ==========================================
CREATE TABLE personal_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_id INT NOT NULL,
    notes TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_personal_notes_user_media (user_id, media_id),
    INDEX idx_personal_notes_media (media_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 11. TABEL ACTIVITIES (Social Feed Event Log)
-- ==========================================
CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_id INT NOT NULL,
    action_type ENUM('wishlist', 'in_progress', 'finished', 'review') NOT NULL,
    review_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_activities_user_created (user_id, created_at DESC),
    INDEX idx_activities_media (media_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media_items(id) ON DELETE CASCADE,
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ==========================================
-- 12. TABEL CURATED_LISTS (Editorial / Browse Lists)
-- ==========================================
CREATE TABLE curated_lists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,         -- Contoh: 'Japanese Literature', 'New Releases'
    description TEXT DEFAULT NULL,
    media_type ENUM('all', 'movie', 'book', 'music', 'game') DEFAULT 'all',
    sort_order INT DEFAULT 0,            -- Untuk mengatur urutan tampil di layar Browse
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_curated_lists_type_order (media_type, sort_order)
) ENGINE=InnoDB;

-- ==========================================
-- 13. TABEL CURATED_LIST_ITEMS (Many-to-Many Curated_lists <-> Media_items)
-- ==========================================
CREATE TABLE curated_list_items (
    curated_list_id INT NOT NULL,
    media_id INT NOT NULL,

    PRIMARY KEY (curated_list_id, media_id),
    INDEX idx_cli_media (media_id),
    FOREIGN KEY (curated_list_id) REFERENCES curated_lists(id) ON DELETE CASCADE,
    FOREIGN KEY (media_id) REFERENCES media_items(id) ON DELETE CASCADE
) ENGINE=InnoDB;