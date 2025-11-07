-- Binwize Waste Management System Database Schema
-- Updated to reflect the current mobile + PHP backend implementation

CREATE DATABASE IF NOT EXISTS wms;
USE wms;

-- =====================================================================
--  AREAS
-- =====================================================================
CREATE TABLE IF NOT EXISTS areas (
    area_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  USERS
-- =====================================================================
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','officer','resident') NOT NULL DEFAULT 'resident',
    phone VARCHAR(20),
    area_id INT,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  REPORTS (Resident submissions)
-- =====================================================================
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    area_id INT NOT NULL,
    description TEXT NOT NULL,
    photo LONGTEXT, -- base64 string uploaded from the mobile app
    status ENUM('Pending','In Progress','Collected') NOT NULL DEFAULT 'Pending',
    assigned_officer_id INT,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (area_id) REFERENCES areas(area_id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_officer_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  OFFICER TASKS (mirrors report assignments)
-- =====================================================================
CREATE TABLE IF NOT EXISTS officer_tasks (
    task_id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    officer_id INT NOT NULL,
    status ENUM('Pending','In Progress','Collected') NOT NULL DEFAULT 'Pending',
    photo_after LONGTEXT, -- proof photo after collection (base64)
    completed_at TIMESTAMP NULL,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (officer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY uk_officer_tasks_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  NOTIFICATIONS
-- =====================================================================
CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  RATINGS (Resident feedback on completed reports)
-- =====================================================================
CREATE TABLE IF NOT EXISTS ratings (
    rating_id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    user_id INT NOT NULL,
    stars INT NOT NULL CHECK (stars BETWEEN 1 AND 5),
    feedback TEXT,
    created_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    FOREIGN KEY (report_id) REFERENCES reports(report_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
--  SAMPLE DATA (optional for local testing)
-- =====================================================================
INSERT INTO areas (name, description, created_by, updated_by) VALUES
('Downtown', 'Central business district', 1, 1),
('Residential Area A', 'North residential zone', 1, 1),
('Residential Area B', 'South residential zone', 1, 1),
('Industrial Zone', 'Industrial and commercial area', 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

-- Default users (passwords are plain text for demonstration; hash in production)
INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES
('System Admin', 'admin@binwize.com', 'admin123', 'admin', '1234567890', 1, 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), phone = VALUES(phone), area_id = VALUES(area_id);

INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES
('John Officer', 'officer@binwize.com', 'officer123', 'officer', '1234567891', 1, 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), phone = VALUES(phone), area_id = VALUES(area_id);

INSERT INTO users (name, email, password, role, phone, area_id, created_by, updated_by) VALUES
('Jane Resident', 'resident@binwize.com', 'resident123', 'resident', '1234567892', 2, 1, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), phone = VALUES(phone), area_id = VALUES(area_id);

-- Welcome notifications so each role sees the feature working
INSERT INTO notifications (user_id, message, is_read, created_by, updated_by) VALUES
(1, 'Welcome Admin! Review new waste reports from residents.', 0, 1, 1),
(2, 'You will receive task assignments and updates here.', 0, 1, 1),
(3, 'Welcome to BinWize! You can now report waste issues in your area.', 0, 1, 1)
ON DUPLICATE KEY UPDATE message = VALUES(message);

-- =====================================================================
--  INDEXES
-- =====================================================================
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_area ON users(area_id);

CREATE INDEX idx_reports_user_id ON reports(user_id);
CREATE INDEX idx_reports_status ON reports(status);
CREATE INDEX idx_reports_area_id ON reports(area_id);
CREATE INDEX idx_reports_officer ON reports(assigned_officer_id);

CREATE INDEX idx_officer_tasks_officer_id ON officer_tasks(officer_id);
CREATE INDEX idx_officer_tasks_status ON officer_tasks(status);

CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_is_read ON notifications(is_read);

CREATE INDEX idx_ratings_report_id ON ratings(report_id);
CREATE INDEX idx_ratings_user_id ON ratings(user_id);

-- =====================================================================
--  OPTIONAL: QUICK CHECKS (uncomment when needed)
-- =====================================================================
-- DESCRIBE areas;
-- DESCRIBE users;
-- DESCRIBE reports;
-- DESCRIBE officer_tasks;
-- DESCRIBE notifications;
-- DESCRIBE ratings;
