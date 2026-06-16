# Smart Campus - Database Setup & Login Fix

## ✅ Issues Fixed

### 1. **Database Connection Error**
**Problem:** `Fatal error: Uncaught mysqli_sql_exception: Unknown database 'smart_campus_db'`

**Root Cause:** The `mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)` was enabled before attempting database selection, causing an exception when the database didn't exist.

**Solution Applied:** Modified [backend/config/db_connect.php](backend/config/db_connect.php) to:
- Connect to MySQL without selecting a database first
- Create database and disable error reporting exceptions during initial setup
- Re-enable strict error reporting AFTER database creation
- Automatically create all tables and seed data

---

## 🚀 Quick Setup Steps

### Step 1: Start XAMPP Services
1. Open XAMPP Control Panel
2. Click **Start** for:
   - **Apache** (Port 80)
   - **MySQL** (Port 3306)

### Step 2: Initialize Database
1. Visit: `http://localhost/Smart_Campus_Management_System2/setup.php`
2. Wait for all checkmarks (✓) to appear
3. You should see confirmation messages

### Step 3: Test Login
Visit: `http://localhost/Smart_Campus_Management_System2/login.html`

---

## 👤 Test Credentials

Use these credentials to test login:

| Role | Email | Password | Dashboard |
|------|-------|----------|-----------|
| **Admin** | admin@smartcampus.com | Password123 | Admin Dashboard |
| **Faculty** | karim@faculty.com | Password123 | Faculty Dashboard |
| **Student** | rahim@student.com | Password123 | Student Dashboard |

---

## ✓ Verification Checklist

### Database Setup
- [ ] Can access `http://localhost/Smart_Campus_Management_System2/setup.php`
- [ ] Setup page shows "✓ Connected to MySQL Server"
- [ ] Setup page shows "✓ Database created/exists"
- [ ] Setup page shows "✓ All tables created"
- [ ] Setup page shows "✓ Setup completed successfully!"

### Admin Login
- [ ] Email: admin@smartcampus.com
- [ ] Password: Password123
- [ ] Role: Admin
- [ ] Can access Admin Dashboard

### Faculty Login
- [ ] Email: karim@faculty.com
- [ ] Password: Password123
- [ ] Role: Faculty
- [ ] Can access Faculty Dashboard

### Student Login
- [ ] Email: rahim@student.com
- [ ] Password: Password123
- [ ] Role: Student
- [ ] Can access Student Dashboard

---

## 📝 Database Structure

The system automatically creates these tables:

1. **users** - User accounts (admin, faculty, student)
2. **resources** - Classroom, labs, equipment
3. **resource_bookings** - Resource reservation system
4. **schedules** - Class timetables
5. **attendance** - Student attendance records
6. **payments** - Fee payment tracking
7. **notifications** - System notifications
8. **system_logs** - Activity audit logs

---

## 🔧 Manual Database Setup (If Needed)

If auto-setup fails, you can manually create the database:

```bash
# Open MySQL Command Line or phpMyAdmin
mysql -u root -p

# Create database
CREATE DATABASE IF NOT EXISTS smart_campus_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_campus_db;

# Import tables
SOURCE database/create_tables.sql;

# Import sample data
SOURCE database/seed_data.sql;
```

---

## 🐛 Troubleshooting

### Issue: "Unknown database 'smart_campus_db'"
**Solution:** 
1. Visit `http://localhost/Smart_Campus_Management_System2/setup.php`
2. Wait for database creation to complete
3. Try login again

### Issue: "Invalid email, password or role"
**Solution:**
- Verify credentials match the test accounts above
- Check that "Role" dropdown matches (Student/Faculty/Admin)
- Try registering a new account: `http://localhost/Smart_Campus_Management_System2/register.html`

### Issue: PHP shows blank page
**Solution:**
1. Enable error reporting in PHP
2. Check Apache error logs: `C:\xampp\apache\logs\error.log`
3. Verify MySQL is running in XAMPP Control Panel

### Issue: Cannot access project URL
**Solution:**
- URL should be: `http://localhost/Smart_Campus_Management_System2/`
- Verify Apache is running (green indicator in XAMPP)
- Check folder is in: `C:\xampp\htdocs\`

---

## 📂 File Changes Made

### Fixed Files:
1. **[backend/config/db_connect.php](backend/config/db_connect.php)** 
   - Fixed database connection initialization order
   - Moved strict error reporting to after database creation

### New Files:
1. **[setup.php](setup.php)** 
   - One-click database initialization
   - Displays setup status and test credentials

---

## 📞 Support

If login still doesn't work after setup:
1. Check XAMPP MySQL is running
2. Visit setup.php and verify all steps pass
3. Check browser console for JavaScript errors (F12)
4. Review Apache error logs

---

**Last Updated:** 2026-06-13  
**System:** Smart Campus Management System v2  
**Database:** MySQL 5.7+  
**PHP:** 7.4+
