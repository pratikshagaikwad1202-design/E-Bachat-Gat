-- E-Bachat SHG Management System Database Schema
-- Create database
CREATE DATABASE IF NOT EXISTS ebachat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ebachat;

-- Members table (create first - referenced by users)
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    mobile VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    address TEXT,
    photo_path VARCHAR(255),
    signature_path VARCHAR(255),
    join_date DATE NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Users table for authentication
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') NOT NULL DEFAULT 'member',
    member_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
);

-- Savings table
CREATE TABLE IF NOT EXISTS savings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    month INT NOT NULL CHECK (month BETWEEN 1 AND 12),
    year INT NOT NULL,
    payment_date DATE NOT NULL,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Loans table
CREATE TABLE IF NOT EXISTS loans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    interest_rate DECIMAL(5, 2) NOT NULL DEFAULT 12.00,
    duration_months INT NOT NULL DEFAULT 12,
    purpose TEXT,
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    applied_date DATE NOT NULL,
    approved_date DATE,
    approved_by INT,
    total_repayable DECIMAL(12, 2),
    emi_amount DECIMAL(12, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Loan payments table
CREATE TABLE IF NOT EXISTS loan_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    amount DECIMAL(12, 2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_type ENUM('emi', 'lump') DEFAULT 'emi',
    notes TEXT,
    received_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Meetings table (SHG group meetings)
CREATE TABLE IF NOT EXISTS meetings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meeting_date DATE NOT NULL,
    meeting_time TIME DEFAULT '10:00:00',
    location VARCHAR(255) DEFAULT 'Group Center',
    topic VARCHAR(255),
    notes TEXT,
    total_members INT DEFAULT 0,
    present_count INT DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Meeting attendance table
CREATE TABLE IF NOT EXISTS meeting_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    meeting_id INT NOT NULL,
    member_id INT NOT NULL,
    status ENUM('present', 'absent') DEFAULT 'present',
    notes VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (meeting_id, member_id)
);

-- Insert default admin user (password: admin123)
-- Note: Change this password in production!
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Create indexes for better performance
CREATE INDEX idx_meetings_date ON meetings(meeting_date);
CREATE INDEX idx_attendance_meeting ON meeting_attendance(meeting_id);
CREATE INDEX idx_savings_member ON savings(member_id);
CREATE INDEX idx_savings_date ON savings(year, month);
CREATE INDEX idx_loans_member ON loans(member_id);
CREATE INDEX idx_loans_status ON loans(status);
CREATE INDEX idx_loan_payments_loan ON loan_payments(loan_id);

-- Create views for easy reporting
CREATE VIEW member_savings_summary AS
SELECT 
    m.id AS member_id,
    m.name,
    m.mobile,
    COALESCE(SUM(s.amount), 0) AS total_savings,
    COUNT(s.id) AS saving_entries
FROM members m
LEFT JOIN savings s ON m.id = s.member_id
WHERE m.status = 'active'
GROUP BY m.id, m.name, m.mobile;

CREATE VIEW loan_summary AS
SELECT 
    l.id AS loan_id,
    l.member_id,
    m.name AS member_name,
    l.amount,
    l.interest_rate,
    l.duration_months,
    l.total_repayable,
    l.emi_amount,
    l.status,
    l.applied_date,
    l.approved_date,
    COALESCE(SUM(lp.amount), 0) AS total_paid,
    (l.total_repayable - COALESCE(SUM(lp.amount), 0)) AS remaining_amount
FROM loans l
JOIN members m ON l.member_id = m.id
LEFT JOIN loan_payments lp ON l.id = lp.loan_id
GROUP BY l.id, l.member_id, m.name, l.amount, l.interest_rate, 
         l.duration_months, l.total_repayable, l.emi_amount, 
         l.status, l.applied_date, l.approved_date;
