-- Multi-School Management System — clean schema (MySQL 5.7+ / MariaDB 10.2+)
-- Import via phpMyAdmin or: mysql -u root < database/install.sql

CREATE DATABASE IF NOT EXISTS lycee_ms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lycee_ms;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS entertainment;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS about_content;
DROP TABLE IF EXISTS home_slides;
DROP TABLE IF EXISTS home_hero;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS schools;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(64) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    totp_secret VARCHAR(128) NULL DEFAULT NULL,
    totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    totp_recovery_hashes TEXT NULL DEFAULT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NULL,
    profile_image VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schools (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(190) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    logo_url VARCHAR(500) NULL,
    address TEXT NULL,
    phone VARCHAR(40) NULL,
    email VARCHAR(190) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NOT NULL,
    registration_code VARCHAR(32) NOT NULL UNIQUE,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NULL,
    level VARCHAR(40) NOT NULL,
    parent_name VARCHAR(120) NULL,
    parent_phone VARCHAR(40) NULL,
    province VARCHAR(80) NULL,
    district VARCHAR(80) NULL,
    sector VARCHAR(80) NULL,
    cell VARCHAR(80) NULL,
    village VARCHAR(80) NULL,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reg_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reg_admin FOREIGN KEY (reviewed_by) REFERENCES admins(id) ON DELETE SET NULL,
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_reg FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_key VARCHAR(96) NOT NULL,
    school_id INT UNSIGNED NULL,
    sender_type ENUM('visitor','student','admin') NOT NULL,
    sender_name VARCHAR(120) NOT NULL,
    visitor_token VARCHAR(64) NULL,
    student_id INT UNSIGNED NULL,
    admin_id INT UNSIGNED NULL,
    body TEXT NOT NULL,
    is_read_by_admin TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msg_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    CONSTRAINT fk_msg_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL,
    CONSTRAINT fk_msg_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL,
    KEY idx_conversation (conversation_key, created_at),
    KEY idx_visitor (visitor_token),
    KEY idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    excerpt VARCHAR(500) NULL,
    content MEDIUMTEXT NOT NULL,
    image_url VARCHAR(500) NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'published',
    published_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_news_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    CONSTRAINT fk_news_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
    UNIQUE KEY uq_news_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE entertainment (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id INT UNSIGNED NULL,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    excerpt VARCHAR(500) NULL,
    content MEDIUMTEXT NOT NULL,
    image_url VARCHAR(500) NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'published',
    published_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ent_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    CONSTRAINT fk_ent_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL,
    UNIQUE KEY uq_ent_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE about_content (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(64) NOT NULL UNIQUE,
    title VARCHAR(200) NULL,
    body MEDIUMTEXT NOT NULL,
    image_url VARCHAR(500) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    updated_by INT UNSIGNED NULL,
    CONSTRAINT fk_about_admin FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE home_hero (
    id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
    headline VARCHAR(255) NOT NULL,
    subheadline TEXT NULL,
    updated_by INT UNSIGNED NULL,
    CONSTRAINT fk_hero_admin FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE home_slides (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    image_url VARCHAR(500) NOT NULL,
    caption VARCHAR(255) NULL,
    link_url VARCHAR(500) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default admin: admin / admin123
INSERT INTO admins (username, password_hash, full_name, email) VALUES
('admin', '$2y$10$HZfJ58MW4qb/kxNPZlxOROvNmbIwYJ8A64.q0K2YUuugrj4Vzxuj2', 'System Administrator', 'admin@schools.local');

INSERT INTO schools (name, slug, address, phone, email, is_active) VALUES
('Lycee de Muhura', 'lycee-de-muhura', 'Muhura Sector, Gicumbi District', '+250 788 000 001', 'info@lyceemuhura.edu.rw', 1),
('Eaglecrest Academy', 'eaglecrest-academy', 'Kigali City', '+250 788 000 002', 'info@eaglecrest.rw', 1);

INSERT INTO home_hero (id, headline, subheadline, updated_by) VALUES
(1, 'Excellence Across Our Schools', 'Multi-school registration, secure portals, and unified communication — built for modern education.', 1);

INSERT INTO about_content (section_key, title, body, updated_by) VALUES
('mission', 'Our Mission', 'We deliver quality education through dedicated staff, strong community ties, and technology that connects students, families, and administrators.', 1),
('vision', 'Our Vision', 'To be a trusted network of schools where every learner is supported to grow with confidence and integrity.', 1);

INSERT INTO home_slides (image_url, caption, sort_order, is_active) VALUES
('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=1200&q=80', 'Welcome to our campuses', 1, 1),
('https://images.unsplash.com/photo-1564981797816-1043664bf78d?w=1200&q=80', 'Learning together', 2, 1),
('https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=1200&q=80', 'Sports & community', 3, 1);

INSERT INTO news (school_id, title, slug, excerpt, content, status, published_at, created_by) VALUES
(NULL, 'New term registration open', 'new-term-registration-open', 'Applications are open for the upcoming academic year.', '<p>We are accepting registrations across all partner schools. Complete your application online and track your status from the student portal.</p>', 'published', NOW(), 1),
(NULL, 'STEM week highlights', 'stem-week-highlights', 'Students showcased robotics and science projects.', '<p>STEM week brought exciting projects from every level. Congratulations to all participants.</p>', 'published', NOW(), 1);

INSERT INTO entertainment (school_id, title, slug, excerpt, content, status, published_at, created_by) VALUES
(NULL, 'Inter-school football friendly', 'football-friendly', 'Annual friendly match series kicks off next month.', '<p>Teams from each campus will compete in a friendly tournament. Schedules will be posted in the student portal.</p>', 'published', NOW(), 1);
