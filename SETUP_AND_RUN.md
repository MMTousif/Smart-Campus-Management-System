# Smart Campus Management System - Setup & Run Guide

## Quick Start

### 1. **Start XAMPP Services**
Open XAMPP Control Panel and start:
- Apache (Port 80)
- MySQL (Port 3306)

### 2. **Access the Project**
Navigate to: `http://localhost/Smart_Campus_Management_System2/`

---

## Database Setup

### Auto-Setup (First Access)
When you first access the project, the PHP will automatically:
1. Create database `smart_campus_db`
2. Create all tables
3. Seed sample data
4. Create default admin user

**No manual SQL import needed!** The system handles everything via `backend/config/db_connect.php`

### Manual Setup (Optional)
If auto-setup fails, manually import SQL files:

```bash
# Open MySQL Command Line or phpMyAdmin
mysql -u root -p
USE smart_campus_db;
SOURCE database/create_tables.sql;
SOURCE database/seed_data.sql;
```

---

## Test Credentials

### Admin Login
- **Email:** `admin@smartcampus.com`
- **Password:** `Password123`
- **Role:** Admin

### Student Login
- **Email:** `rahim@student.com`
- **Password:** `Password123`
- **Role:** Student

### Faculty Login
- **Email:** `karim@faculty.com`
- **Password:** `Password123`
- **Role:** Faculty

---

## User Accounts in System

| Full Name | Email | Role | User Code | Password | Status |
|-----------|-------|------|-----------|----------|--------|
| Admin User | admin@smartcampus.com | admin | ADM-1001 | Password123 | active |
| Rahim Ahmed | rahim@student.com | student | STU-1001 | Password123 | active |
| Nusrat Jahan | nusrat@student.com | student | STU-1002 | Password123 | active |
| Karim Hasan | karim@faculty.com | faculty | FAC-2001 | Password123 | active |
| Dr. Hasan Mahmud | hasan@faculty.com | faculty | FAC-2002 | Password123 | active |

---

## Project Structure

```
├── index.html                          # Homepage
├── login.html                          # Login page
├── register.html                       # Registration page
├── dashboard.html                      # Main dashboard
├── assets/
│   ├── css/
│   │   ├── style.css                   # Main styles
│   │   ├── dashboard.css               # Dashboard specific
│   │   └── responsive.css              # Mobile responsive
│   └── js/
│       ├── auth.js                     # Login/Register validation
│       ├── main.js                     # Main functionality
│       ├── api.js                      # API helpers
│       ├── attendance.js               # Attendance features
│       ├── booking.js                  # Resource booking
│       ├── schedule.js                 # Schedule features
│       └── payment.js                  # Payment features
├── backend/
│   ├── auth/
│   │   ├── login.php                   # Login handler
│   │   ├── register.php                # Registration handler
│   │   ├── logout.php                  # Logout handler
│   │   └── session.php                 # Session management
│   ├── config/
│   │   └── db_connect.php              # Database connection
│   ├── student/                        # Student endpoints
│   ├── faculty/                        # Faculty endpoints
│   ├── admin/                          # Admin endpoints
│   └── notifications/                  # Notification system
├── frontend/                           # HTML templates by role
│   ├── student/
│   ├── faculty/
│   └── admin/
└── database/
    ├── create_tables.sql               # Database schema
    └── seed_data.sql                   # Sample data
```

---

## Features Overview

### Student Features
- ✅ Mark Attendance
- ✅ Book Resources
- ✅ View Schedule
- ✅ Pay Fees
- ✅ View Reports
- ✅ Manage Profile

### Faculty Features
- ✅ Verify Attendance
- ✅ Update Schedule
- ✅ View Class Reports
- ✅ Manage Notifications

### Admin Features
- ✅ Manage Users
- ✅ Manage Resources
- ✅ Manage Schedule
- ✅ Verify Payments
- ✅ View System Logs

---

## Common Issues & Fixes

### Issue: "Database connection failed"
**Solution:**
1. Ensure MySQL is running in XAMPP Control Panel
2. Check `backend/config/db_connect.php` - default password is `tousif5232#@`
3. If MySQL password is different, update the config file

### Issue: "Login fails with 'Invalid email, password or role'"
**Solution:**
1. Ensure you selected the correct role (Student/Faculty/Admin)
2. Check database has user data: Open phpMyAdmin → smart_campus_db → users table
3. Verify email matches exactly (case-sensitive)

### Issue: "Cannot access dashboard after login"
**Solution:**
1. Check browser console for JavaScript errors
2. Ensure PHP files have proper session handling
3. Check that frontend HTML files exist in correct paths

### Issue: "CSS not loading / Page looks broken"
**Solution:**
1. Clear browser cache (Ctrl+Shift+Delete)
2. Check file paths in CSS/JS links are relative
3. Ensure XAMPP DocumentRoot is correctly set to htdocs

---

## Testing the System

### Test Login Flow
1. Go to `http://localhost/Smart_Campus_Management_System2/login.html`
2. Enter test credentials above
3. Select appropriate role
4. Click Login
5. Should redirect to role-specific dashboard

### Test Student Features
1. Login as student
2. Test marking attendance
3. Test booking resource
4. Test viewing schedule
5. Test payment submission

### Test Admin Features
1. Login as admin
2. Access admin dashboard
3. Test managing users
4. Test managing resources
5. Test viewing system logs

---

## API Endpoints

### Authentication
- `POST /backend/auth/login.php` - Login user
- `POST /backend/auth/register.php` - Register user
- `GET /backend/auth/logout.php` - Logout user
- `GET /backend/auth/session.php` - Check session

### Student Endpoints
- `POST /backend/student/mark_attendance.php` - Mark attendance
- `POST /backend/student/submit_attendance.php` - Submit attendance
- `POST /backend/student/book_resource.php` - Book resource
- `POST /backend/student/submit_payment.php` - Submit payment
- `GET /backend/student/get_my_attendance.php` - Get student attendance
- `GET /backend/student/get_my_payments.php` - Get student payments
- `GET /backend/student/get_student_reports.php` - Get reports

### Faculty Endpoints
- `GET /backend/faculty/get_pending_attendance.php` - Get pending approvals
- `POST /backend/faculty/verify_attendance.php` - Verify attendance
- `POST /backend/faculty/update_attendance_status.php` - Update status
- `POST /backend/faculty/update_class_schedule.php` - Update schedule
- `GET /backend/faculty/attendance_api.php` - Get attendance data

### Admin Endpoints
- `GET /backend/admin/manage_users.php` - User management
- `GET /backend/admin/manage_resources.php` - Resource management
- `GET /backend/admin/manage_schedule.php` - Schedule management
- `POST /backend/admin/verify_payment.php` - Verify payment
- `GET /backend/admin/system_logs.php` - View system logs

---

## Database Configuration

**File:** `backend/config/db_connect.php`

Default Settings:
```php
$host = "localhost";
$username = "root";              // MySQL username
$password = "tousif5232#@";      // MySQL password
$database = "smart_campus_db";   // Database name
```

**To customize:**
1. Edit `backend/config/db_connect.php`
2. Update `$password` to match your MySQL password
3. Or set environment variables:
   ```bash
   SET DB_USER=root
   SET DB_PASS=your_password
   SET DB_NAME=smart_campus_db
   ```

---

## Development Notes

### Session Management
- Sessions are started automatically in `backend/auth/session.php`
- Session variables stored: `user_id`, `email`, `role`, `full_name`, `user_code`, `department`, `logged_in`
- Session timeout: Default PHP session timeout (24 minutes)

### Password Security
- Passwords hashed using `password_hash()` with default algorithm (bcrypt)
- Password verification using `password_verify()`
- Test password: `Password123` → Hash: `$2y$10$wH6B3vUwN2FPJMDm5JjGke6pfT3TwBjz01zrD8VxZuwN6VwXyYyG.`

### Error Handling
- All PHP files have error reporting enabled
- Errors displayed in browser for development
- Input sanitized using `htmlspecialchars()` and prepared statements
- SQL injection prevention via parameterized queries

---

## Support & Troubleshooting

### Check XAMPP Status
```bash
# On Windows
cd C:\xampp
xampp-control.exe
```

### Check PHP Version
```bash
# PHP should be 7.4 or higher
php -v
```

### Check MySQL Connection
```bash
# Connect to MySQL
mysql -u root -p
SHOW DATABASES;
```

### Enable PHP Error Log
Edit `php.ini` in XAMPP/php folder:
```ini
error_log = "C:\xampp\php\logs\php_error.log"
```

---

## Next Steps

1. ✅ Start XAMPP (Apache + MySQL)
2. ✅ Access `http://localhost/Smart_Campus_Management_System2/`
3. ✅ Test login with provided credentials
4. ✅ Explore student/faculty/admin dashboards
5. ✅ Test all features and APIs

**Enjoy using Smart Campus Management System!** 🎓
