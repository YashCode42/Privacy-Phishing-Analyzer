-- Create database
CREATE DATABASE IF NOT EXISTS privacy_analyzer;
USE privacy_analyzer;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    dob DATE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Risk patterns table
CREATE TABLE IF NOT EXISTS risk_patterns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pattern VARCHAR(255) NOT NULL UNIQUE,
    type ENUM('keyword', 'url') NOT NULL,
    description TEXT,
    risk_level INT DEFAULT 70,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Analysis logs table
CREATE TABLE IF NOT EXISTS analysis_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    input TEXT NOT NULL,
    result TEXT,
    type VARCHAR(50),
    user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Policy submissions
CREATE TABLE IF NOT EXISTS policy_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(100) NOT NULL,
    user_email VARCHAR(100) NOT NULL,
    policy_text TEXT NOT NULL,
    policy_type ENUM('privacy_policy', 'terms_of_service', 'other') DEFAULT 'privacy_policy',
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    analysis_status ENUM('pending', 'analyzed', 'completed') DEFAULT 'pending',
    total_score INT DEFAULT 0,
    risk_level ENUM('safe', 'low', 'medium', 'high') DEFAULT 'safe',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Detected risks
CREATE TABLE IF NOT EXISTS detected_risks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    policy_submission_id INT NOT NULL,
    pattern_id INT NULL,
    pattern_text VARCHAR(255) NOT NULL,
    risk_type ENUM('keyword', 'url', 'structure') NOT NULL,
    risk_level INT NOT NULL,
    description TEXT,
    line_number INT NULL,
    confidence_score DECIMAL(5,2) DEFAULT 0.00,
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (policy_submission_id) REFERENCES policy_submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (pattern_id) REFERENCES risk_patterns(id) ON DELETE SET NULL
);

-- User reports
CREATE TABLE IF NOT EXISTS user_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    policy_submission_id INT NOT NULL,
    report_number VARCHAR(20) UNIQUE NOT NULL,
    overall_score INT NOT NULL,
    risk_summary TEXT NOT NULL,
    recommendations TEXT,
    analysis_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    report_status ENUM('draft', 'final', 'archived') DEFAULT 'final',
    FOREIGN KEY (policy_submission_id) REFERENCES policy_submissions(id) ON DELETE CASCADE
);

-- Indexes for performance
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_risk_patterns_type ON risk_patterns(type);
CREATE INDEX idx_analysis_logs_user ON analysis_logs(user_id);
CREATE INDEX idx_policy_submissions_user ON policy_submissions(user_id);
CREATE INDEX idx_detected_risks_submission ON detected_risks(policy_submission_id);
CREATE INDEX idx_user_reports_submission ON user_reports(policy_submission_id);
CREATE INDEX idx_user_reports_number ON user_reports(report_number);

-- Default admin user (password = admin123)
INSERT INTO admin_users (username, password) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE username=username;

-- Sample risk patterns
INSERT IGNORE INTO risk_patterns (pattern, type, description, risk_level) VALUES
('login', 'keyword', 'Login credential stealing - High Risk', 100),
('password', 'keyword', 'Password field - High Risk', 100),
('credit card', 'keyword', 'Credit card fraud - High Risk', 100),
('bank', 'keyword', 'Banking fraud - High Risk', 100),
('paypal', 'keyword', 'PayPal fraud - High Risk', 100),
('security alert', 'keyword', 'Security alert scam - Medium Risk', 70),
('act now', 'keyword', 'Urgency tactic - Medium Risk', 70),
('click here', 'keyword', 'Suspicious link - Medium Risk', 70),
('paypal-verification.com', 'url', 'Fake PayPal domain - High Risk', 100),
('secure-login.co', 'url', 'Fake secure login - High Risk', 100),
('.tk', 'url', 'Suspicious TLD - High Risk', 100),
('.ml', 'url', 'Suspicious TLD - High Risk', 100),
('http://', 'url', 'Non-HTTPS URL - Medium Risk', 70);

-- Sample submission
INSERT INTO policy_submissions (user_name, user_email, policy_text, policy_type, total_score, risk_level) VALUES
('Test User', 'test@example.com', 'This is a sample privacy policy for testing.', 'privacy_policy', 75, 'medium');

-- Show tables
SHOW TABLES;
