-- ═══════════════════════════════════════
--  Student CRUD System — Database Schema
-- ═══════════════════════════════════════

CREATE DATABASE IF NOT EXISTS student_crud;
USE student_crud;

-- Users table (login/register)
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Students table
CREATE TABLE IF NOT EXISTS students (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    grade      VARCHAR(10)  NOT NULL,
    section    VARCHAR(10)  NOT NULL,
    status     ENUM('Active','Inactive') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Sample data
INSERT INTO students (name, email, grade, section, status) VALUES
('Abebe Girma',    'abebe@school.et',   'Grade 10', 'A', 'Active'),
('Tigist Haile',   'tigist@school.et',  'Grade 11', 'B', 'Active'),
('Dawit Bekele',   'dawit@school.et',   'Grade 10', 'C', 'Inactive'),
('Meron Tadesse',  'meron@school.et',   'Grade 12', 'A', 'Active'),
('Yonas Kebede',   'yonas@school.et',   'Grade 11', 'A', 'Active');
