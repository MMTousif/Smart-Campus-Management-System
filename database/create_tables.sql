-- ==========================================================
-- Smart Campus Management System Database Schema
-- Database Name: smart_campus_db
-- Technology: MySQL / XAMPP / phpMyAdmin
-- ==========================================================

CREATE DATABASE IF NOT EXISTS smart_campus_db;
USE smart_campus_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    user_code VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    department VARCHAR(100),
    role ENUM('student', 'faculty', 'admin') NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('active', 'pending', 'inactive') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_name VARCHAR(100) NOT NULL,
    resource_type ENUM('Classroom', 'Computer Lab', 'Seminar Hall', 'Projector', 'Equipment') NOT NULL,
    capacity INT NULL,
    location VARCHAR(150) NOT NULL,
    status ENUM('available', 'booked', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS resource_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id VARCHAR(50) NOT NULL UNIQUE,
    student_id VARCHAR(50) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    resource_type VARCHAR(100) NOT NULL,
    resource_name VARCHAR(100) NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attendance_id VARCHAR(50) NOT NULL UNIQUE,
    student_id VARCHAR(50) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    course_code VARCHAR(50) NOT NULL,
    section VARCHAR(20) DEFAULT 'A',
    attendance_date DATE NOT NULL,
    attendance_time TIME NOT NULL,
    attendance_method VARCHAR(50) NOT NULL,
    status ENUM('present', 'late', 'absent') DEFAULT 'present',
    verification_status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    class_code VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(150) NOT NULL,
    course_code VARCHAR(50) NOT NULL,
    faculty_id VARCHAR(50) NOT NULL,
    department VARCHAR(100) NOT NULL,
    class_day ENUM('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday') NOT NULL,
    room VARCHAR(100) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('scheduled', 'rescheduled', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS schedule_change_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id VARCHAR(50) NOT NULL UNIQUE,
    faculty_id VARCHAR(50) NOT NULL,
    faculty_name VARCHAR(100) NOT NULL,
    course_code VARCHAR(50) NOT NULL,
    requested_date DATE NOT NULL,
    requested_time TIME NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_id VARCHAR(50) NOT NULL UNIQUE,
    student_id VARCHAR(50) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    course_code VARCHAR(50),
    amount DECIMAL(10,2) DEFAULT 0.00,
    payment_method ENUM('bkash', 'nagad', 'rocket', 'card', 'bank_transfer', 'offline') NOT NULL,
    transaction_id VARCHAR(100),
    payment_slip VARCHAR(255),
    remarks TEXT,
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    verified_at TIMESTAMP NULL DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    notification_id VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    sender_name VARCHAR(100) NOT NULL,
    sender_role VARCHAR(50) NOT NULL,
    receiver_role ENUM('student', 'faculty', 'admin', 'all') NOT NULL,
    notification_type ENUM('general', 'schedule', 'payment', 'attendance', 'resource', 'urgent') DEFAULT 'general',
    status ENUM('unread', 'read') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_id VARCHAR(50) UNIQUE,
    user_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) NOT NULL,
    activity TEXT NOT NULL,
    ip_address VARCHAR(100),
    status VARCHAR(50) DEFAULT 'Success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

DELIMITER $$

CREATE TRIGGER before_system_logs_insert
BEFORE INSERT ON system_logs
FOR EACH ROW
BEGIN
    IF NEW.log_id IS NULL OR NEW.log_id = '' THEN
        SET NEW.log_id = CONCAT('LOG-', UNIX_TIMESTAMP(), '-', FLOOR(RAND() * 1000));
    END IF;
END$$

DELIMITER ;
