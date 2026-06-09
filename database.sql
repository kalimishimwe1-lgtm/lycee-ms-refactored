CREATE DATABASE IF NOT EXISTS eaglecrest_db;
USE eaglecrest_db;

-- Table for admin users
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for students
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    level ENUM('Level 3', 'Level 4', 'Level 5') NOT NULL,
    address TEXT NOT NULL,
    parent_name VARCHAR(100) NOT NULL,
    parent_phone VARCHAR(20) NOT NULL,
    prev_school VARCHAR(100) NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Rejected') DEFAULT 'Pending',
    registration_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table for teachers
CREATE TABLE IF NOT EXISTS teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    subject VARCHAR(50) NOT NULL,
    level VARCHAR(50) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin (password: admin123)
INSERT INTO admin_users (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample students
INSERT INTO students (name, dob, gender, phone, email, level, address, parent_name, parent_phone, prev_school, status, registration_date) VALUES
('Alice Mugisha', '2008-03-15', 'Female', '+250788111222', 'alice.m@gmail.com', 'Level 3', 'KG 45 Street, Kigali', 'Grace Mugisha', '+250788333444', 'Green Hills Academy', 'Confirmed', '2025-01-02'),
('Brian Niyonzima', '2007-07-22', 'Male', '+250785222333', 'brian.n@gmail.com', 'Level 4', 'KN 2 Ave, Kigali', 'Peter Niyonzima', '+250785444555', 'Riviera High School', 'Confirmed', '2025-01-03'),
('Claire Uwase', '2006-11-10', 'Female', '+250790333444', 'claire.u@gmail.com', 'Level 5', 'KK 15 Road, Kigali', 'Denise Uwase', '+250790555666', 'Vision 2020 Academy', 'Confirmed', '2025-01-04'),
('David Habimana', '2008-01-28', 'Male', '+250782444555', 'david.h@gmail.com', 'Level 3', 'KG 67 Ave, Kigali', 'Samuel Habimana', '+250782666777', 'La Colombiere', 'Pending', '2025-01-05'),
('Esther Ishimwe', '2007-05-14', 'Female', '+250786555666', 'esther.i@gmail.com', 'Level 4', 'KN 3 Street, Kigali', 'Claire Ishimwe', '+250786777888', 'St. Paul\'s School', 'Pending', '2025-01-06');

-- Insert sample teachers
INSERT INTO teachers (name, subject, level, phone, email) VALUES
('Mrs. Beanthitide Nyirakanyana', 'Mathematics', 'Level 3', '+250788234567', 'c.nyirakanyana@eaglecrest.rw'),
('Mr. Jean-Pierre Mugisha', 'Physics', 'Level 4, 5', '+250785345678', 'jp.mugisha@eaglecrest.rw'),
('Ms. Grace Mukamana', 'English', 'All Levels', '+250790456789', 'g.mukamana@eaglecrest.rw');