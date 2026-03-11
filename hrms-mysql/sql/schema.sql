-- =============================================
-- HRMS - MySQL Schema
-- Run in phpMyAdmin: Import this file
-- OR paste in phpMyAdmin SQL tab and click Go
-- =============================================

CREATE DATABASE IF NOT EXISTS hrms_mysql;
USE hrms_mysql;

-- Admins table
CREATE TABLE IF NOT EXISTS admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT NOW()
);

-- States master table
CREATE TABLE IF NOT EXISTS states (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

-- Districts master table
CREATE TABLE IF NOT EXISTS districts (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    state_id INT NOT NULL,
    name     VARCHAR(100) NOT NULL,
    FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE CASCADE
);

-- Employees table
CREATE TABLE IF NOT EXISTS employees (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    phone       VARCHAR(15)  NOT NULL,
    age         INT          NOT NULL,
    state_id    INT,
    district_id INT,
    gender      VARCHAR(10)  NOT NULL,
    skills      TEXT,
    file_path   VARCHAR(255) DEFAULT '',
    username    VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    status      VARCHAR(10)  DEFAULT 'active',
    created_at  DATETIME     DEFAULT NOW(),
    updated_at  DATETIME     DEFAULT NOW(),
    FOREIGN KEY (state_id)    REFERENCES states(id),
    FOREIGN KEY (district_id) REFERENCES districts(id)
);

-- =============================================
-- Seed Data - States
-- =============================================
INSERT INTO states (name) VALUES
('Tamil Nadu'),
('Kerala'),
('Karnataka'),
('Andhra Pradesh'),
('Maharashtra'),
('Delhi');

-- =============================================
-- Seed Data - Districts
-- =============================================

-- Tamil Nadu (id=1)
INSERT INTO districts (state_id, name) VALUES
(1, 'Chennai'),
(1, 'Coimbatore'),
(1, 'Madurai'),
(1, 'Salem'),
(1, 'Trichy'),
(1, 'Tirunelveli');

-- Kerala (id=2)
INSERT INTO districts (state_id, name) VALUES
(2, 'Thiruvananthapuram'),
(2, 'Kochi'),
(2, 'Kozhikode'),
(2, 'Thrissur');

-- Karnataka (id=3)
INSERT INTO districts (state_id, name) VALUES
(3, 'Bengaluru'),
(3, 'Mysuru'),
(3, 'Mangaluru');

-- Andhra Pradesh (id=4)
INSERT INTO districts (state_id, name) VALUES
(4, 'Visakhapatnam'),
(4, 'Vijayawada'),
(4, 'Guntur');

-- Maharashtra (id=5)
INSERT INTO districts (state_id, name) VALUES
(5, 'Mumbai'),
(5, 'Pune'),
(5, 'Nagpur');

-- Delhi (id=6)
INSERT INTO districts (state_id, name) VALUES
(6, 'New Delhi'),
(6, 'North Delhi'),
(6, 'South Delhi');
