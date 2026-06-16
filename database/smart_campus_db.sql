-- ==========================================================
-- Smart Campus Management System Database
-- Database Name: smart_campus_db
-- Technology: MySQL / XAMPP / phpMyAdmin
-- ==========================================================

CREATE DATABASE IF NOT EXISTS smart_campus_db;
USE smart_campus_db;

-- ==========================================================
-- 1. USERS TABLE
-- Stores student, faculty and admin account information
-- ==========================================================

CREATE TABLE users (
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

-- ==========================================================
-- 2. RESOURCES TABLE
-- Stores classroom, lab, seminar hall and equipment details
-- ==========================================================

CREATE TABLE resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_name VARCHAR(100) NOT NULL,
    resource_type ENUM('Classroom', 'Computer Lab', 'Seminar Hall', 'Projector', 'Equipment') NOT NULL,
    capacity INT NULL,
    location VARCHAR(150) NOT NULL,
    status ENUM('available', 'booked', 'maintenance') DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================================
-- 3. RESOURCE BOOKINGS TABLE
-- Stores resource booking requests submitted by students
-- ==========================================================

CREATE TABLE resource_bookings (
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

-- ==========================================================
-- 4. ATTENDANCE TABLE
-- Stores student attendance records
-- ==========================================================

CREATE TABLE attendance (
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

-- ==========================================================
-- 5. SCHEDULES TABLE
-- Stores class schedule information
-- ==========================================================

CREATE TABLE schedules (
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

-- ==========================================================
-- 6. SCHEDULE CHANGE REQUESTS TABLE
-- Faculty can request schedule changes
-- ==========================================================

CREATE TABLE schedule_change_requests (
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

-- ==========================================================
-- 7. PAYMENTS TABLE
-- Stores online and offline payment information
-- ==========================================================

CREATE TABLE payments (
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

-- ==========================================================
-- 8. NOTIFICATIONS TABLE
-- Stores notification messages for students, faculty and admin
-- ==========================================================

CREATE TABLE notifications (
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

-- ==========================================================
-- 9. SYSTEM LOGS TABLE
-- Stores login, payment, attendance and admin activity logs
-- ==========================================================

CREATE TABLE system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_id VARCHAR(50) UNIQUE,
    user_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) NOT NULL,
    activity TEXT NOT NULL,
    ip_address VARCHAR(100),
    status VARCHAR(50) DEFAULT 'Success',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================================
-- 10. AUTO LOG ID TRIGGER
-- Automatically creates log ID like LOG-1, LOG-2
-- ==========================================================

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

-- ==========================================================
-- 11. DEMO USERS
-- Default password for all demo users: 123456
-- Hash generated using PHP password_hash()
-- ==========================================================

INSERT INTO users 
(full_name, user_code, email, phone, department, role, password, status)
VALUES
('Admin User', 'ADM-1001', 'admin@smartcampus.com', '01700000001', 'Administration', 'admin', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),

('Rahim Ahmed', 'STU-1001', 'rahim@student.com', '01700000002', 'CSE', 'student', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),

('Nusrat Jahan', 'STU-1002', 'nusrat@student.com', '01700000003', 'CSE', 'student', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),

('Karim Hasan', 'FAC-2001', 'karim@faculty.com', '01700000004', 'CSE', 'faculty', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),

('Dr. Hasan Mahmud', 'FAC-2002', 'hasan@faculty.com', '01700000005', 'CSE', 'faculty', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active');

-- ==========================================================
-- 12. DEMO RESOURCES
-- ==========================================================

INSERT INTO resources
(resource_name, resource_type, capacity, location, status)
VALUES
('Room 301', 'Classroom', 60, 'Building A, 3rd Floor', 'available'),
('Room 405', 'Classroom', 55, 'Building A, 4th Floor', 'available'),
('Computer Lab 1', 'Computer Lab', 40, 'Building B, 2nd Floor', 'available'),
('Computer Lab 2', 'Computer Lab', 45, 'Building B, 3rd Floor', 'available'),
('Seminar Hall A', 'Seminar Hall', 120, 'Main Building, Ground Floor', 'available'),
('Projector 01', 'Projector', NULL, 'Admin Office', 'available');

-- ==========================================================
-- 13. DEMO SCHEDULES
-- ==========================================================

INSERT INTO schedules
(course_name, course_code, faculty_id, department, class_day, room, start_time, end_time, status)
VALUES
('Software Engineering', 'CSE-321', 'FAC-2001', 'CSE', 'Sunday', 'Room 301', '09:00:00', '10:30:00', 'scheduled'),
('Database Management System', 'CSE-322', 'FAC-2001', 'CSE', 'Sunday', 'Computer Lab 2', '11:00:00', '12:30:00', 'scheduled'),
('Artificial Intelligence', 'CSE-323', 'FAC-2002', 'CSE', 'Monday', 'Room 405', '10:00:00', '11:30:00', 'scheduled'),
('Web Engineering', 'CSE-324', 'FAC-2002', 'CSE', 'Wednesday', 'Computer Lab 1', '09:00:00', '10:30:00', 'scheduled');

-- ==========================================================
-- 14. DEMO ATTENDANCE
-- ==========================================================

INSERT INTO attendance
(attendance_id, student_id, student_name, course_code, section, attendance_date, attendance_time, attendance_method, status, verification_status, class_code)
VALUES
('ATT-1001', 'STU-1001', 'Rahim Ahmed', 'CSE-321', 'A', '2026-05-10', '09:05:00', 'QR Code', 'present', 'verified', 'CSE321A'),
('ATT-1002', 'STU-1001', 'Rahim Ahmed', 'CSE-322', 'A', '2026-05-11', '11:02:00', 'Manual Code', 'present', 'verified', 'CSE322A'),
('ATT-1003', 'STU-1002', 'Nusrat Jahan', 'CSE-321', 'A', '2026-05-10', '09:12:00', 'QR Code', 'late', 'verified', 'CSE321A'),
('ATT-1004', 'STU-1002', 'Nusrat Jahan', 'CSE-323', 'A', '2026-05-12', '10:00:00', 'Face Recognition', 'present', 'pending', 'CSE323A');

-- ==========================================================
-- 15. DEMO RESOURCE BOOKINGS
-- ==========================================================

INSERT INTO resource_bookings
(booking_id, student_id, student_name, resource_type, resource_name, booking_date, start_time, end_time, purpose, status)
VALUES
('BOOK-1001', 'STU-1001', 'Rahim Ahmed', 'Computer Lab', 'Computer Lab 2', '2026-05-16', '10:00:00', '12:00:00', 'Project practice and group work', 'approved'),
('BOOK-1002', 'STU-1002', 'Nusrat Jahan', 'Seminar Hall', 'Seminar Hall A', '2026-05-18', '14:00:00', '16:00:00', 'Final project presentation', 'pending');

-- ==========================================================
-- 16. DEMO PAYMENTS
-- ==========================================================

INSERT INTO payments
(payment_id, student_id, student_name, amount, payment_method, transaction_id, payment_slip, status, created_at, verified_at)
VALUES
('PAY-1001', 'STU-1001', 'Rahim Ahmed', 10000.00, 'bkash', 'TXN-987654', NULL, 'verified', '2026-05-10 10:20:00', '2026-05-10 11:00:00'),
('PAY-1002', 'STU-1002', 'Nusrat Jahan', 8000.00, 'nagad', 'TXN-123456', NULL, 'pending', '2026-05-12 09:30:00', NULL),
('PAY-1003', 'STU-1001', 'Rahim Ahmed', 0.00, 'offline', 'BANK-554433', 'backend/uploads/payment_slips/demo_slip.png', 'pending', '2026-05-13 12:00:00', NULL);

-- ==========================================================
-- 17. DEMO NOTIFICATIONS
-- ==========================================================

INSERT INTO notifications
(notification_id, title, message, sender_name, sender_role, receiver_role, notification_type, status)
VALUES
('NOT-1001', 'Class Rescheduled', 'Artificial Intelligence class has been moved to 3:00 PM.', 'Admin User', 'admin', 'student', 'schedule', 'unread'),
('NOT-1002', 'Payment Reminder', 'Please complete your semester fee payment before the deadline.', 'Admin User', 'admin', 'student', 'payment', 'unread'),
('NOT-1003', 'Attendance Verification', 'Some attendance records are waiting for faculty verification.', 'Admin User', 'admin', 'faculty', 'attendance', 'unread'),
('NOT-1004', 'System Maintenance', 'Smart Campus system will be under maintenance tonight.', 'Admin User', 'admin', 'all', 'urgent', 'unread');

-- ==========================================================
-- 18. DEMO SYSTEM LOGS
-- ==========================================================

INSERT INTO system_logs
(user_name, role, activity, ip_address, status)
VALUES
('Admin User', 'Admin', 'System database initialized successfully', '127.0.0.1', 'Success'),
('Rahim Ahmed', 'Student', 'Student logged in', '127.0.0.1', 'Success'),
('Karim Hasan', 'Faculty', 'Faculty viewed attendance records', '127.0.0.1', 'Success');