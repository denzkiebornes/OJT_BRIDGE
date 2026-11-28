-- Create the database and select it before creating the tables.
CREATE DATABASE IF NOT EXISTS kcc_ojt_bridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kcc_ojt_bridge;

-- Store local employer accounts and their coordinator verification state.
CREATE TABLE IF NOT EXISTS employers (
     id INT NOT NULL AUTO_INCREMENT,
     company_name VARCHAR(150) NOT NULL,
     mayor_permit_num VARCHAR(100) NOT NULL,
     bir_tin VARCHAR(100) NOT NULL,
     contact_email VARCHAR(150) NOT NULL,
     password VARCHAR(255) NOT NULL,
     verification_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
     PRIMARY KEY (id),
     UNIQUE KEY uq_employer_email (contact_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Store protected coordinator login credentials for the admin dashboard.
CREATE TABLE IF NOT EXISTS coordinators (
     id INT NOT NULL AUTO_INCREMENT,
     full_name VARCHAR(120) NOT NULL,
     email VARCHAR(150) NOT NULL,
     password_hash VARCHAR(255) NOT NULL,
     created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
     PRIMARY KEY (id),
     UNIQUE KEY uq_coordinator_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Connect each internship slot to the employer that created it.
CREATE TABLE IF NOT EXISTS ojt_slots (
     slot_id INT NOT NULL AUTO_INCREMENT,
     employer_id INT NOT NULL,
     job_title VARCHAR(120) NOT NULL,
     target_course VARCHAR(50) NOT NULL,
     required_hours INT NOT NULL,
     slots_available INT NOT NULL,
     PRIMARY KEY (slot_id),
     CONSTRAINT fk_ojt_employer FOREIGN KEY (employer_id) REFERENCES employers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Store fictional sample alumni profiles for the public demonstration site.
CREATE TABLE IF NOT EXISTS alumni_mentors (
     alumni_id INT NOT NULL AUTO_INCREMENT,
     name VARCHAR(100) NOT NULL,
     course_graduated VARCHAR(50) NOT NULL,
     year_graduated INT NOT NULL,
     current_expertise VARCHAR(180) NOT NULL,
     current_company VARCHAR(150) NOT NULL,
     PRIMARY KEY (alumni_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Store one student's application for one OJT opening and prevent duplicate applications.
CREATE TABLE IF NOT EXISTS ojt_applications (
     application_id INT NOT NULL AUTO_INCREMENT,
     slot_id INT NOT NULL,
     student_name VARCHAR(120) NOT NULL,
     student_number VARCHAR(50) NOT NULL,
     course VARCHAR(50) NOT NULL,
     email VARCHAR(150) NOT NULL,
     phone VARCHAR(30) NOT NULL,
     application_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
     privacy_consent_at DATETIME NOT NULL,
     submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
     PRIMARY KEY (application_id),
     UNIQUE KEY uq_slot_student (slot_id, student_number),
     CONSTRAINT fk_application_slot FOREIGN KEY (slot_id) REFERENCES ojt_slots (slot_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create the default coordinator account required to access the approval dashboard.
INSERT INTO coordinators (full_name, email, password_hash) VALUES
('Program Coordinator', 'Adminlngkol@email.com', '$2y$10$vO5PkdzUmPCgBZsIyZxcU.IB4sV/XDw4rRwCoy4uKR/RXT8aUQ2jm')
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash);

-- Seed verified partner accounts so directory pages have data for a fresh demo.
-- The shared demo password for these preloaded accounts is password123.
INSERT INTO employers (company_name, mayor_permit_num, bir_tin, contact_email, password, verification_status) VALUES
('Demo Business 001', 'DEMO-PERMIT-001', 'DEMO-TIN-001', 'business001@example.invalid', '$2y$10$YbdB.em/iCYTTfXjAz38mOfR7h2SJgyA/nKJ4MM.sUf4n4nrXzniu', 'Verified'),
('Demo Business 002', 'DEMO-PERMIT-002', 'DEMO-TIN-002', 'business002@example.invalid', '$2y$10$YbdB.em/iCYTTfXjAz38mOfR7h2SJgyA/nKJ4MM.sUf4n4nrXzniu', 'Verified'),
('Demo Business 003', 'DEMO-PERMIT-003', 'DEMO-TIN-003', 'business003@example.invalid', '$2y$10$YbdB.em/iCYTTfXjAz38mOfR7h2SJgyA/nKJ4MM.sUf4n4nrXzniu', 'Verified'),
('Demo Business 004', 'DEMO-PERMIT-004', 'DEMO-TIN-004', 'business004@example.invalid', '$2y$10$YbdB.em/iCYTTfXjAz38mOfR7h2SJgyA/nKJ4MM.sUf4n4nrXzniu', 'Pending');

-- Add sample roles; these IDs correspond to the four employers above on a fresh import.
INSERT INTO ojt_slots (employer_id, job_title, target_course, required_hours, slots_available) VALUES
(1, 'Bank Operations Intern', 'BSBA', 600, 4),
(2, 'Health Records Assistant', 'BSIT', 486, 3),
(3, 'Logistics Data Clerk', 'BSIT', 486, 4),
(3, 'Supply Chain Intern', 'BSBA', 600, 5),
(1, 'Customer Service Intern', 'BSED', 486, 2);

-- Use clearly synthetic profiles so the demo does not attribute credentials to real people.
INSERT INTO alumni_mentors (name, course_graduated, year_graduated, current_expertise, current_company) VALUES
('Demo Graduate 001', 'BSIT', 2022, 'Sample web development and cloud skills', 'Fictional Demo Organization 001'),
('Demo Graduate 002', 'BSBA', 2021, 'Sample finance and customer service skills', 'Fictional Demo Organization 002'),
('Demo Graduate 003', 'BSED', 2023, 'Sample curriculum and education technology skills', 'Fictional Demo Organization 003'),
('Demo Graduate 004', 'BSIT', 2019, 'Sample data analysis and systems support skills', 'Fictional Demo Organization 004'),
('Demo Graduate 005', 'BSBA', 2020, 'Sample human resource management skills', 'Fictional Demo Organization 005');
