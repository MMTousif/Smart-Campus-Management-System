USE smart_campus_db;

INSERT INTO users 
(full_name, user_code, email, phone, department, role, password, status)
VALUES
('Admin User', 'ADM-1001', 'admin@smartcampus.com', '01700000001', 'Administration', 'admin', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),
('Rahim Ahmed', 'STU-1001', 'rahim@student.com', '01700000002', 'CSE', 'student', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),
('Nusrat Jahan', 'STU-1002', 'nusrat@student.com', '01700000003', 'CSE', 'student', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),
('Karim Hasan', 'FAC-2001', 'karim@faculty.com', '01700000004', 'CSE', 'faculty', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active'),
('Dr. Hasan Mahmud', 'FAC-2002', 'hasan@faculty.com', '01700000005', 'CSE', 'faculty', '$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.', 'active');

INSERT INTO resources
(resource_name, resource_type, capacity, location, status)
VALUES
('Room 301', 'Classroom', 60, 'Building A, 3rd Floor', 'available'),
('Room 405', 'Classroom', 55, 'Building A, 4th Floor', 'available'),
('Computer Lab 1', 'Computer Lab', 40, 'Building B, 2nd Floor', 'available'),
('Computer Lab 2', 'Computer Lab', 45, 'Building B, 3rd Floor', 'available'),
('Seminar Hall A', 'Seminar Hall', 120, 'Main Building, Ground Floor', 'available'),
('Projector 01', 'Projector', NULL, 'Admin Office', 'available');

INSERT INTO schedules
(course_name, course_code, faculty_id, department, class_day, room, start_time, end_time, status)
VALUES
('Software Engineering', 'CSE-321', 'FAC-2001', 'CSE', 'Sunday', 'Room 301', '09:00:00', '10:30:00', 'scheduled'),
('Database Management System', 'CSE-322', 'FAC-2001', 'CSE', 'Sunday', 'Computer Lab 2', '11:00:00', '12:30:00', 'scheduled'),
('Artificial Intelligence', 'CSE-323', 'FAC-2002', 'CSE', 'Monday', 'Room 405', '10:00:00', '11:30:00', 'scheduled'),
('Web Engineering', 'CSE-324', 'FAC-2002', 'CSE', 'Wednesday', 'Computer Lab 1', '09:00:00', '10:30:00', 'scheduled');

INSERT INTO attendance
(attendance_id, student_id, student_name, course_code, section, attendance_date, attendance_time, attendance_method, status, verification_status, class_code)
VALUES
('ATT-1001', 'STU-1001', 'Rahim Ahmed', 'CSE-321', 'A', '2026-05-10', '09:05:00', 'QR Code', 'present', 'verified', 'CSE321A'),
('ATT-1002', 'STU-1001', 'Rahim Ahmed', 'CSE-322', 'A', '2026-05-11', '11:02:00', 'Manual Code', 'present', 'verified', 'CSE322A'),
('ATT-1003', 'STU-1002', 'Nusrat Jahan', 'CSE-321', 'A', '2026-05-10', '09:12:00', 'QR Code', 'late', 'verified', 'CSE321A'),
('ATT-1004', 'STU-1002', 'Nusrat Jahan', 'CSE-323', 'A', '2026-05-12', '10:00:00', 'Face Recognition', 'present', 'pending', 'CSE323A');

INSERT INTO resource_bookings
(booking_id, student_id, student_name, resource_type, resource_name, booking_date, start_time, end_time, purpose, status)
VALUES
('BOOK-1001', 'STU-1001', 'Rahim Ahmed', 'Computer Lab', 'Computer Lab 2', '2026-05-16', '10:00:00', '12:00:00', 'Project practice and group work', 'approved'),
('BOOK-1002', 'STU-1002', 'Nusrat Jahan', 'Seminar Hall', 'Seminar Hall A', '2026-05-18', '14:00:00', '16:00:00', 'Final project presentation', 'pending');

INSERT INTO payments
(payment_id, student_id, student_name, amount, payment_method, transaction_id, payment_slip, status, created_at, verified_at)
VALUES
('PAY-1001', 'STU-1001', 'Rahim Ahmed', 10000.00, 'bkash', 'TXN-987654', NULL, 'verified', '2026-05-10 10:20:00', '2026-05-10 11:00:00'),
('PAY-1002', 'STU-1002', 'Nusrat Jahan', 8000.00, 'nagad', 'TXN-123456', NULL, 'pending', '2026-05-12 09:30:00', NULL),
('PAY-1003', 'STU-1001', 'Rahim Ahmed', 0.00, 'offline', 'BANK-554433', 'backend/uploads/payment_slips/demo_slip.png', 'pending', '2026-05-13 12:00:00', NULL);

INSERT INTO notifications
(notification_id, title, message, sender_name, sender_role, receiver_role, notification_type, status)
VALUES
('NOT-1001', 'Class Rescheduled', 'Artificial Intelligence class has been moved to 3:00 PM.', 'Admin User', 'admin', 'student', 'schedule', 'unread'),
('NOT-1002', 'Payment Reminder', 'Please complete your semester fee payment before the deadline.', 'Admin User', 'admin', 'student', 'payment', 'unread'),
('NOT-1003', 'Attendance Verification', 'Some attendance records are waiting for faculty verification.', 'Admin User', 'admin', 'faculty', 'attendance', 'unread'),
('NOT-1004', 'System Maintenance', 'Smart Campus system will be under maintenance tonight.', 'Admin User', 'admin', 'all', 'urgent', 'unread');

INSERT INTO system_logs
(user_name, role, activity, ip_address, status)
VALUES
('Admin User', 'Admin', 'System database initialized successfully', '127.0.0.1', 'Success'),
('Rahim Ahmed', 'Student', 'Student logged in', '127.0.0.1', 'Success'),
('Karim Hasan', 'Faculty', 'Faculty viewed attendance records', '127.0.0.1', 'Success');
