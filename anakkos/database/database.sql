-- AnakKos Database Schema
-- Student Budget Management System

CREATE DATABASE IF NOT EXISTS anakkos;
USE anakkos;

-- Users table (basic auth + income setup)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    monthly_income DECIMAL(12,2) DEFAULT 0,
    income_date DATE NULL COMMENT 'Date when monthly income was set',
    onboarding_complete BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Fixed costs/liabilities
CREATE TABLE liabilities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    type ENUM('rent', 'electricity', 'water', 'internet', 'laundry', 'other') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Expense categories (presets)
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    name_id VARCHAR(50) NOT NULL COMMENT 'Indonesian name',
    icon VARCHAR(50) NOT NULL,
    color VARCHAR(20) DEFAULT '#6b7280',
    is_blocked_in_survival BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default categories
INSERT INTO categories (name, name_id, icon, color, is_blocked_in_survival, sort_order) VALUES
('Street Food', 'Jajanan', '🍜', '#f59e0b', FALSE, 1),
('Instant Noodles', 'Mie Instan', '🍝', '#eab308', FALSE, 2),
('Rice & Meals', 'Nasi & Makan', '🍚', '#22c55e', FALSE, 3),
('Transport', 'Transportasi', '🛵', '#3b82f6', FALSE, 4),
('Printing/Supplies', 'Print/ATK', '📚', '#8b5cf6', FALSE, 5),
('Hangout/Coffee', 'Nongkrong', '☕', '#ec4899', TRUE, 6),
('Online Shopping', 'Belanja Online', '🛒', '#ef4444', TRUE, 7),
('Laundry', 'Laundry', '👕', '#06b6d4', FALSE, 8),
('Phone Credit', 'Pulsa', '📱', '#10b981', FALSE, 9),
('Health', 'Kesehatan', '💊', '#f43f5e', FALSE, 10),
('Entertainment', 'Hiburan', '🎮', '#a855f7', TRUE, 11),
('Other', 'Lainnya', '📦', '#6b7280', FALSE, 99);

-- Daily expenses
CREATE TABLE expenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    note VARCHAR(255) NULL,
    expense_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    INDEX idx_user_date (user_id, expense_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Savings goals (Homecoming Fund)
CREATE TABLE goals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    target_amount DECIMAL(12,2) NOT NULL,
    current_amount DECIMAL(12,2) DEFAULT 0,
    daily_contribution DECIMAL(12,2) DEFAULT 0,
    target_date DATE NULL,
    is_active BOOLEAN DEFAULT TRUE,
    is_completed BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Bill reminders (The Nagger)
CREATE TABLE bills (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    amount DECIMAL(12,2) NULL,
    due_day INT NOT NULL COMMENT 'Day of month (1-31)',
    is_recurring BOOLEAN DEFAULT TRUE,
    is_paid_this_month BOOLEAN DEFAULT FALSE,
    last_paid_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Monthly summaries (for reports)
CREATE TABLE monthly_summaries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    month_year DATE NOT NULL COMMENT 'First day of month',
    total_income DECIMAL(12,2) NOT NULL,
    total_liabilities DECIMAL(12,2) NOT NULL,
    total_expenses DECIMAL(12,2) DEFAULT 0,
    total_saved DECIMAL(12,2) DEFAULT 0,
    rollover_amount DECIMAL(12,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_month (user_id, month_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sessions table for PHP session handling
CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NULL,
    data TEXT,
    last_activity INT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
