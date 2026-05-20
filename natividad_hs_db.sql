-- ============================================================
-- NATIVIDAD HIGH SCHOOL PERFORMANCE DASHBOARD
-- Database: natividad_hs_db
-- ============================================================

CREATE DATABASE IF NOT EXISTS natividad_hs_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE natividad_hs_db;

-- ============================================================
-- TABLE 1: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    full_name VARCHAR(150),
    role ENUM('Admin','Encoder','Viewer') DEFAULT 'Viewer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE 2: grade_levels
-- ============================================================
CREATE TABLE IF NOT EXISTS grade_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_name VARCHAR(50) NOT NULL,
    level_type ENUM('Junior High','Senior High') NOT NULL
);

INSERT INTO grade_levels (grade_name, level_type) VALUES
('Grade 7',  'Junior High'),
('Grade 8',  'Junior High'),
('Grade 9',  'Junior High'),
('Grade 10', 'Junior High'),
('Grade 11', 'Senior High'),
('Grade 12', 'Senior High');

-- ============================================================
-- TABLE 3: strands  (SHS tracks/strands)
-- ============================================================
CREATE TABLE IF NOT EXISTS strands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    strand_code VARCHAR(30) NOT NULL,
    strand_name VARCHAR(100) NOT NULL,
    track VARCHAR(50) NOT NULL,
    sy_start VARCHAR(10),
    sy_end VARCHAR(10),
    applicable_grades VARCHAR(50)
);

INSERT INTO strands (strand_code, strand_name, track, sy_start, sy_end, applicable_grades) VALUES
('TVL-ANIMATION/FBS', 'TVL - Animation and FBS (NC II)', 'TVL', '2021-2022', '2025-2026', '11,12'),
('TVL-COOKERY',     'TVL - Cookery (NC II)',                'TVL', '2024-2025', '2025-2026', '11,12'),
('TVL-BARTENDING',  'TVL - Bartending (NC II)',             'TVL', '2025-2026', '2025-2026', '12'),
('ABM',             'Accountancy, Business and Management', 'Academic', '2021-2022', NULL, '11,12'),
('GAS',             'General Academic Strand',              'Academic', '2021-2022', NULL, '11,12'),
('HUMSS',           'Humanities and Social Sciences',       'Academic', '2023-2024', NULL, '11,12'),
('STEM',            'Science, Technology, Engineering and Mathematics', 'Academic', '2024-2025', NULL, '11,12');

-- ============================================================
-- TABLE 4: enrollment_data
-- ============================================================
CREATE TABLE IF NOT EXISTS enrollment_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT NOT NULL,
    strand_id INT DEFAULT NULL,
    semester ENUM('1st Sem','2nd Sem','Full Year') DEFAULT 'Full Year',
    bosy_enrollment INT NOT NULL DEFAULT 0,
    school_year VARCHAR(20) NOT NULL,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(id),
    FOREIGN KEY (strand_id) REFERENCES strands(id)
);

-- ============================================================
-- TABLE 5: repeaters_data
-- ============================================================
CREATE TABLE IF NOT EXISTS repeaters_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT NOT NULL,
    strand_id INT DEFAULT NULL,
    repeaters_count INT NOT NULL DEFAULT 0,
    school_year VARCHAR(20) NOT NULL,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(id),
    FOREIGN KEY (strand_id) REFERENCES strands(id)
);

-- ============================================================
-- TABLE 6: dropouts_data
-- ============================================================
CREATE TABLE IF NOT EXISTS dropouts_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT NOT NULL,
    strand_id INT DEFAULT NULL,
    dropouts_count INT NOT NULL DEFAULT 0,
    school_year VARCHAR(20) NOT NULL,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(id),
    FOREIGN KEY (strand_id) REFERENCES strands(id)
);

-- ============================================================
-- TABLE 7: classrooms
-- ============================================================
CREATE TABLE IF NOT EXISTS classrooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_code VARCHAR(50) NOT NULL,
    length_m DECIMAL(6,2) NOT NULL,
    width_m DECIMAL(6,2) NOT NULL,
    is_functional TINYINT(1) DEFAULT 1,
    total_area DECIMAL(10,2) GENERATED ALWAYS AS (length_m * width_m) STORED,
    notes TEXT
);

-- ============================================================
-- TABLE 8: seats_data
-- ============================================================
CREATE TABLE IF NOT EXISTS seats_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT NOT NULL,
    strand_id INT DEFAULT NULL,
    available_seats INT NOT NULL DEFAULT 0,
    school_year VARCHAR(20) NOT NULL,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(id),
    FOREIGN KEY (strand_id) REFERENCES strands(id)
);

-- ============================================================
-- TABLE 9: teachers_per_grade (JHS focus)
-- ============================================================
CREATE TABLE IF NOT EXISTS teachers_per_grade (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_level_id INT NOT NULL,
    teacher_count INT NOT NULL DEFAULT 0,
    school_year VARCHAR(20) NOT NULL,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels(id)
);

-- ============================================================
-- TABLE 10: teachers_per_area (SHS / Secondary learning areas)
-- ============================================================
CREATE TABLE IF NOT EXISTS teachers_per_area (
    id INT AUTO_INCREMENT PRIMARY KEY,
    learning_area VARCHAR(100) NOT NULL,
    teacher_count INT NOT NULL DEFAULT 0,
    grade_level_covered VARCHAR(100),
    level_type ENUM('Junior High','Senior High','Both') DEFAULT 'Both',
    school_year VARCHAR(20) NOT NULL
);

-- ============================================================
-- TABLE 11: activity_logs
-- ============================================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action_description TEXT NOT NULL,
    module VARCHAR(100),
    ip_address VARCHAR(45),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- DEFAULT ADMIN USER  (password: Admin@2025)
-- ============================================================
INSERT INTO users (username, password, email, full_name, role) VALUES
('admin', '$2y$10$J1ruHVrXtLKOsNx9nkZhKOGAU64eZsG2HUXfHUSO033SB0RUYGiOm', 'admin@natividad.edu.ph', 'System Administrator', 'Admin');

-- ============================================================
-- SAMPLE SEED DATA — School Years 2021-2022 to 2025-2026
-- ============================================================

-- ENROLLMENT DATA (JHS)
INSERT INTO enrollment_data (grade_level_id, bosy_enrollment, school_year) VALUES
(1, 320, '2021-2022'),(2, 295, '2021-2022'),(3, 278, '2021-2022'),(4, 260, '2021-2022'),
(1, 335, '2022-2023'),(2, 310, '2022-2023'),(3, 285, '2022-2023'),(4, 270, '2022-2023'),
(1, 350, '2023-2024'),(2, 325, '2023-2024'),(3, 298, '2023-2024'),(4, 280, '2023-2024'),
(1, 362, '2024-2025'),(2, 338, '2024-2025'),(3, 310, '2024-2025'),(4, 292, '2024-2025'),
(1, 375, '2025-2026'),(2, 350, '2025-2026'),(3, 325, '2025-2026'),(4, 305, '2025-2026');

-- ENROLLMENT DATA (SHS G11 strands)
INSERT INTO enrollment_data (grade_level_id, strand_id, semester, bosy_enrollment, school_year) VALUES
(5,1,'1st Sem',25,'2021-2022'),(5,1,'2nd Sem',23,'2021-2022'),
(5,2,'1st Sem',30,'2021-2022'),(5,2,'2nd Sem',28,'2021-2022'),
(5,5,'1st Sem',40,'2021-2022'),(5,5,'2nd Sem',38,'2021-2022'),
(5,6,'1st Sem',35,'2021-2022'),(5,6,'2nd Sem',33,'2021-2022'),

(5,1,'1st Sem',27,'2022-2023'),(5,1,'2nd Sem',25,'2022-2023'),
(5,2,'1st Sem',32,'2022-2023'),(5,2,'2nd Sem',30,'2022-2023'),
(5,5,'1st Sem',42,'2022-2023'),(5,5,'2nd Sem',40,'2022-2023'),
(5,6,'1st Sem',37,'2022-2023'),(5,6,'2nd Sem',35,'2022-2023'),

(5,1,'1st Sem',28,'2023-2024'),(5,1,'2nd Sem',26,'2023-2024'),
(5,2,'1st Sem',33,'2023-2024'),(5,2,'2nd Sem',31,'2023-2024'),
(5,5,'1st Sem',44,'2023-2024'),(5,5,'2nd Sem',42,'2023-2024'),
(5,6,'1st Sem',38,'2023-2024'),(5,6,'2nd Sem',36,'2023-2024'),
(5,7,'1st Sem',30,'2023-2024'),(5,7,'2nd Sem',28,'2023-2024'),

(5,1,'1st Sem',29,'2024-2025'),(5,1,'2nd Sem',27,'2024-2025'),
(5,3,'1st Sem',35,'2024-2025'),(5,3,'2nd Sem',33,'2024-2025'),
(5,5,'1st Sem',46,'2024-2025'),(5,5,'2nd Sem',44,'2024-2025'),
(5,6,'1st Sem',40,'2024-2025'),(5,6,'2nd Sem',38,'2024-2025'),
(5,7,'1st Sem',32,'2024-2025'),(5,7,'2nd Sem',30,'2024-2025'),
(5,8,'1st Sem',28,'2024-2025'),(5,8,'2nd Sem',26,'2024-2025'),

(5,1,'1st Sem',30,'2025-2026'),(5,1,'2nd Sem',28,'2025-2026'),
(5,3,'1st Sem',38,'2025-2026'),(5,3,'2nd Sem',36,'2025-2026'),
(5,5,'1st Sem',48,'2025-2026'),(5,5,'2nd Sem',46,'2025-2026'),
(5,6,'1st Sem',42,'2025-2026'),(5,6,'2nd Sem',40,'2025-2026'),
(5,7,'1st Sem',34,'2025-2026'),(5,7,'2nd Sem',32,'2025-2026'),
(5,8,'1st Sem',30,'2025-2026'),(5,8,'2nd Sem',28,'2025-2026');

-- ENROLLMENT DATA (SHS G12)
INSERT INTO enrollment_data (grade_level_id, strand_id, semester, bosy_enrollment, school_year) VALUES
(6,2,'1st Sem',28,'2021-2022'),(6,2,'2nd Sem',26,'2021-2022'),
(6,5,'1st Sem',38,'2021-2022'),(6,5,'2nd Sem',36,'2021-2022'),
(6,6,'1st Sem',33,'2021-2022'),(6,6,'2nd Sem',31,'2021-2022'),

(6,2,'1st Sem',30,'2022-2023'),(6,2,'2nd Sem',28,'2022-2023'),
(6,5,'1st Sem',40,'2022-2023'),(6,5,'2nd Sem',38,'2022-2023'),
(6,6,'1st Sem',35,'2022-2023'),(6,6,'2nd Sem',33,'2022-2023'),

(6,2,'1st Sem',31,'2023-2024'),(6,2,'2nd Sem',29,'2023-2024'),
(6,5,'1st Sem',42,'2023-2024'),(6,5,'2nd Sem',40,'2023-2024'),
(6,6,'1st Sem',36,'2023-2024'),(6,6,'2nd Sem',34,'2023-2024'),
(6,7,'1st Sem',28,'2023-2024'),(6,7,'2nd Sem',26,'2023-2024'),

(6,3,'1st Sem',33,'2024-2025'),(6,3,'2nd Sem',31,'2024-2025'),
(6,5,'1st Sem',44,'2024-2025'),(6,5,'2nd Sem',42,'2024-2025'),
(6,6,'1st Sem',38,'2024-2025'),(6,6,'2nd Sem',36,'2024-2025'),
(6,7,'1st Sem',30,'2024-2025'),(6,7,'2nd Sem',28,'2024-2025'),
(6,8,'1st Sem',26,'2024-2025'),(6,8,'2nd Sem',24,'2024-2025'),

(6,3,'1st Sem',35,'2025-2026'),(6,3,'2nd Sem',33,'2025-2026'),
(6,4,'1st Sem',22,'2025-2026'),(6,4,'2nd Sem',20,'2025-2026'),
(6,5,'1st Sem',46,'2025-2026'),(6,5,'2nd Sem',44,'2025-2026'),
(6,6,'1st Sem',40,'2025-2026'),(6,6,'2nd Sem',38,'2025-2026'),
(6,7,'1st Sem',32,'2025-2026'),(6,7,'2nd Sem',30,'2025-2026'),
(6,8,'1st Sem',28,'2025-2026'),(6,8,'2nd Sem',26,'2025-2026');

-- REPEATERS (JHS)
INSERT INTO repeaters_data (grade_level_id, repeaters_count, school_year) VALUES
(1,12,'2021-2022'),(2,10,'2021-2022'),(3,8,'2021-2022'),(4,6,'2021-2022'),
(1,11,'2022-2023'),(2,9,'2022-2023'),(3,7,'2022-2023'),(4,5,'2022-2023'),
(1,10,'2023-2024'),(2,8,'2023-2024'),(3,6,'2023-2024'),(4,4,'2023-2024'),
(1,9,'2024-2025'),(2,7,'2024-2025'),(3,5,'2024-2025'),(4,3,'2024-2025'),
(1,8,'2025-2026'),(2,6,'2025-2026'),(3,4,'2025-2026'),(4,2,'2025-2026');

-- DROPOUTS (JHS)
INSERT INTO dropouts_data (grade_level_id, dropouts_count, school_year) VALUES
(1,15,'2021-2022'),(2,12,'2021-2022'),(3,10,'2021-2022'),(4,8,'2021-2022'),
(1,13,'2022-2023'),(2,11,'2022-2023'),(3,9,'2022-2023'),(4,7,'2022-2023'),
(1,11,'2023-2024'),(2,9,'2023-2024'),(3,8,'2023-2024'),(4,6,'2023-2024'),
(1,10,'2024-2025'),(2,8,'2024-2025'),(3,7,'2024-2025'),(4,5,'2024-2025'),
(1,8,'2025-2026'),(2,6,'2025-2026'),(3,5,'2025-2026'),(4,4,'2025-2026');

-- CLASSROOMS
INSERT INTO classrooms (room_code, length_m, width_m, is_functional, notes) VALUES
('Room 101', 9.0, 7.0, 1, 'JHS Main Building'),
('Room 102', 9.0, 7.0, 1, 'JHS Main Building'),
('Room 103', 9.0, 7.0, 1, 'JHS Main Building'),
('Room 104', 9.0, 7.0, 1, 'JHS Main Building'),
('Room 105', 9.0, 7.0, 1, 'JHS Main Building'),
('Room 106', 9.0, 7.0, 0, 'Under repair'),
('Room 201', 9.0, 7.0, 1, 'JHS Building 2'),
('Room 202', 9.0, 7.0, 1, 'JHS Building 2'),
('Room 203', 9.0, 7.0, 1, 'JHS Building 2'),
('Room 204', 9.0, 7.0, 0, 'Non-functional'),
('SHS Room 1', 8.0, 6.5, 1, 'SHS Building'),
('SHS Room 2', 8.0, 6.5, 1, 'SHS Building'),
('SHS Room 3', 8.0, 6.5, 1, 'SHS Building'),
('SHS Room 4', 8.0, 6.5, 0, 'Under renovation'),
('Science Lab', 10.0, 8.0, 1, 'Laboratory'),
('Computer Lab', 10.0, 7.5, 1, 'ICT Room');

-- SEATS DATA
INSERT INTO seats_data (grade_level_id, available_seats, school_year) VALUES
(1,320,'2025-2026'),(2,350,'2025-2026'),(3,325,'2025-2026'),(4,305,'2025-2026'),
(5,200,'2025-2026'),(6,180,'2025-2026');

-- TEACHERS PER GRADE (JHS)
INSERT INTO teachers_per_grade (grade_level_id, teacher_count, school_year) VALUES
(1,9,'2025-2026'),(2,8,'2025-2026'),(3,8,'2025-2026'),(4,7,'2025-2026');

-- TEACHERS PER LEARNING AREA
INSERT INTO teachers_per_area (learning_area, teacher_count, grade_level_covered, level_type, school_year) VALUES
('Mathematics',    4, 'Grade 7-10', 'Junior High', '2025-2026'),
('Science',        3, 'Grade 7-10', 'Junior High', '2025-2026'),
('English',        4, 'Grade 7-10', 'Junior High', '2025-2026'),
('Filipino',       3, 'Grade 7-10', 'Junior High', '2025-2026'),
('Araling Panlipunan', 3, 'Grade 7-10', 'Junior High', '2025-2026'),
('MAPEH',          2, 'Grade 7-10', 'Junior High', '2025-2026'),
('TLE/EPP',        2, 'Grade 7-10', 'Junior High', '2025-2026'),
('ESP/Values',     2, 'Grade 7-10', 'Junior High', '2025-2026'),
('Core Subjects',  5, 'Grade 11-12','Senior High', '2025-2026'),
('ABM Subjects',   2, 'Grade 11-12','Senior High', '2025-2026'),
('HUMSS Subjects', 2, 'Grade 11-12','Senior High', '2025-2026'),
('STEM Subjects',  2, 'Grade 11-12','Senior High', '2025-2026'),
('TVL Subjects',   3, 'Grade 11-12','Senior High', '2025-2026'),
('GAS Subjects',   2, 'Grade 11-12','Senior High', '2025-2026');
