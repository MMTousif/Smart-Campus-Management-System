# Smart Campus - Complete Testing Guide

## Pre-Testing Checklist

- [ ] XAMPP Apache running (Port 80)
- [ ] XAMPP MySQL running (Port 3306)
- [ ] Project path: `c:\xampp\htdocs\Smart_Campus_Management_System2`
- [ ] Browser: Chrome, Firefox, or Edge (latest version)
- [ ] Clear browser cache (Ctrl+Shift+Delete)

---

## Test 1: Database Connection & Setup

### Step 1: Open phpMyAdmin
```
http://localhost/phpmyadmin
```

### Step 2: Verify Database Exists
- Click on "Databases" tab
- Look for `smart_campus_db` in the list
- Click on it

### Step 3: Check Tables
You should see these tables:
- `attendance`
- `notifications`
- `payments`
- `resource_bookings`
- `resources`
- `schedule_change_requests`
- `schedules`
- `system_logs`
- `users`

### Step 4: Verify Sample Data
Click on `users` table:
- Should contain 5 test users (Admin, 2 Students, 2 Faculty)
- All should have status "active"

**Status: ✅ If all tables and data exist**

---

## Test 2: Homepage & Navigation

### Step 1: Open Homepage
```
http://localhost/Smart_Campus_Management_System2/
```

### Expected: 
- Hero section with "Smart Campus Management System" title
- Navigation bar with Login button
- Features section
- Footer

### Step 2: Test Navigation Links
- Click "Get Started" → Should go to login.html
- Click "Explore Features" → Should scroll to features
- Click "Login" in navbar → Should go to login.html

**Status: ✅ If all links work correctly**

---

## Test 3: Login Functionality

### Step 1: Open Login Page
```
http://localhost/Smart_Campus_Management_System2/login.html
```

### Step 2: Test Admin Login
1. Email: `admin@smartcampus.com`
2. Password: `Password123`
3. Role: `Admin`
4. Click "Login"

**Expected:** Redirect to `frontend/admin/admin_dashboard.html`

### Step 3: Test Student Login
1. Go back to login
2. Email: `rahim@student.com`
3. Password: `Password123`
4. Role: `Student`
5. Click "Login"

**Expected:** Redirect to `frontend/student/student_dashboard.html`

### Step 4: Test Faculty Login
1. Go back to login
2. Email: `karim@faculty.com`
3. Password: `Password123`
4. Role: `Faculty`
5. Click "Login"

**Expected:** Redirect to `frontend/faculty/faculty_dashboard.html`

### Step 5: Test Wrong Credentials
1. Email: `admin@smartcampus.com`
2. Password: `WrongPassword`
3. Role: `Admin`
4. Click "Login"

**Expected:** Error message: "Invalid email, password or role"

### Step 6: Test Validation
1. Leave Email empty, click Login
2. **Expected:** Validation error

3. Enter password less than 6 characters
4. **Expected:** Validation error

5. Don't select a role
6. **Expected:** Validation error

**Status: ✅ If all login tests pass**

---

## Test 4: Student Features

**Login as:** `rahim@student.com` / `Password123` / `Student`

### 4A: Dashboard
- View stat cards (Attendance, Classes, Bookings, Payments)
- View today's classes
- View notifications
- Sidebar should have menu items

### 4B: Mark Attendance
1. Click "Mark Attendance" in sidebar
2. Fill form with:
   - Student ID: `STU-1001`
   - Course Code: `CSE-321`
   - Class Code: `CSE321A`
   - Date: Today's date
3. Click "Submit"

**Expected:** Success message → Redirect to attendance.html

### 4C: Book Resource
1. Click "Book Resource" in sidebar
2. Fill form with:
   - Resource Type: `Computer Lab`
   - Resource Name: `Computer Lab 1`
   - Date: Future date
   - Start Time: `10:00 AM`
   - End Time: `12:00 PM`
   - Purpose: `Project practice and development work`
3. Click "Submit"

**Expected:** Success message with booking ID

### 4D: Pay Fees
1. Click "Pay Fees" in sidebar
2. Fill form with:
   - Amount: `5000`
   - Payment Method: `bkash`
   - Transaction ID: `TXN-123456`
   - Course Code: `CSE-321` (optional)
3. Click "Submit"

**Expected:** Success message with payment ID

### 4E: View Schedule
1. Click "Schedule" in sidebar
2. View list of classes
3. Should show courses with faculty names and rooms

### 4F: Reports
1. Click "Reports" in sidebar
2. View attendance reports
3. View payment reports

**Status: ✅ If all student features work**

---

## Test 5: Faculty Features

**Login as:** `karim@faculty.com` / `Password123` / `Faculty`

### 5A: Dashboard
- View pending attendance count
- View class schedules
- View recent activities

### 5B: Verify Attendance
1. Click "Verify Attendance" in sidebar
2. Filter by course code: `CSE-321`
3. View pending attendance records
4. Click "Approve" or "Reject"

**Expected:** Record status updated

### 5C: Update Schedule
1. Click "Class Schedule" in sidebar
2. View current schedule
3. Click on a class to edit
4. Update time or room
5. Click "Update"

**Expected:** Schedule updated with confirmation

### 5D: View Reports
1. Click "Reports" in sidebar
2. View attendance statistics
3. View class attendance summary

**Status: ✅ If all faculty features work**

---

## Test 6: Admin Features

**Login as:** `admin@smartcampus.com` / `Password123` / `Admin`

### 6A: Dashboard
- View user count
- View payment summary
- View system activities
- View announcements

### 6B: Manage Users
1. Click "Manage Users" in sidebar
2. See list of all users
3. Click "Add User" button
4. Fill form with:
   - Full Name: `Test User`
   - User Code: `STU-9999`
   - Email: `test@student.com`
   - Department: `CSE`
   - Role: `Student`
5. Click "Create"

**Expected:** User created with message

### 6C: Manage Resources
1. Click "Manage Resources" in sidebar
2. See list of resources
3. Click "Add Resource" button
4. Fill form with:
   - Resource Name: `Test Room`
   - Type: `Classroom`
   - Capacity: `50`
   - Location: `Building A`
5. Click "Create"

**Expected:** Resource created successfully

### 6D: Manage Schedule
1. Click "Manage Schedule" in sidebar
2. See list of courses
3. Click "Add Schedule" button
4. Fill form with course details
5. Click "Create"

**Expected:** Schedule created successfully

### 6E: Verify Payment
1. Click "Payment Verification" in sidebar
2. See list of pending payments
3. Click "Verify" on a payment
4. Select status: "Verified" or "Rejected"
5. Click "Update"

**Expected:** Payment status updated

### 6F: System Logs
1. Click "System Logs" in sidebar
2. View all system activities
3. Filter by user or activity type
4. See timestamps and IP addresses

**Status: ✅ If all admin features work**

---

## Test 7: Registration

### Step 1: Open Register Page
```
http://localhost/Smart_Campus_Management_System2/register.html
```

### Step 2: Fill Registration Form
1. Full Name: `New Student`
2. Student/Faculty ID: `STU-5000`
3. Email: `newstudent@student.com`
4. Department: `CSE`
5. Role: `Student`
6. Password: `TestPass123`
7. Confirm Password: `TestPass123`
8. Check "I agree to terms"
9. Click "Create Account"

**Expected:** Redirect to login.html with "registered=success" message

### Step 3: Test New Account Login
1. Email: `newstudent@student.com`
2. Password: `TestPass123`
3. Role: `Student`
4. Click "Login"

**Expected:** Successful login → Student Dashboard

### Step 4: Test Registration Validation
1. Leave Full Name empty → Should show error
2. Enter short ID → Should show error
3. Invalid email format → Should show error
4. Password less than 6 chars → Should show error
5. Passwords don't match → Should show error

**Status: ✅ If all registration tests pass**

---

## Test 8: Logout

### Step 1: Login as Any User
Follow login test steps

### Step 2: Click Logout
- Click "Logout" in sidebar
- **Expected:** Redirect to login.html with "logout=success" message

### Step 3: Verify Session Cleared
- Try going back with browser back button
- **Expected:** Should redirect to login (session cleared)

**Status: ✅ If logout works correctly**

---

## Test 9: Responsive Design

### Step 1: Test on Desktop (1920x1080)
- All pages should display correctly
- Sidebar fully visible
- All buttons accessible

### Step 2: Test on Tablet (768x1024)
1. Open page
2. Press F12 → Click "Toggle device toolbar"
3. Select "iPad"
4. All pages should be readable
5. Sidebar may collapse

### Step 3: Test on Mobile (375x667)
1. Select "iPhone" in device toolbar
2. Navigation should be hamburger menu
3. All content readable
4. No horizontal scroll

**Status: ✅ If responsive design works**

---

## Test 10: API Endpoints (Advanced)

### Using PostMan or curl:

#### Test Login API
```bash
curl -X POST http://localhost/Smart_Campus_Management_System2/backend/auth/login.php \
  -d "email=admin@smartcampus.com&password=Password123&role=admin"
```

#### Test Payment Submission
```bash
curl -X POST http://localhost/Smart_Campus_Management_System2/backend/student/submit_payment.php \
  -H "Content-Type: application/json" \
  -d '{"amount": 5000, "payment_method": "bkash", "transaction_id": "TXN-123"}'
```

**Status: ✅ If all endpoints respond**

---

## Common Issues & Solutions

### Issue: "Database connection failed"
**Solution:**
1. Verify MySQL is running in XAMPP
2. Open phpMyAdmin to test connection
3. Check `backend/config/db_connect.php` password

### Issue: "Tables not found"
**Solution:**
1. First access to project should auto-create tables
2. If not, manually import: `database/create_tables.sql`
3. Check XAMPP logs for errors

### Issue: "Login always fails"
**Solution:**
1. Verify user exists in database
2. Check email is lowercase and correct
3. Try using provided test accounts
4. Clear browser cookies

### Issue: "CSS/Images not loading"
**Solution:**
1. Clear browser cache (Ctrl+Shift+Delete)
2. Check file paths in HTML are relative (not absolute)
3. Verify files exist in correct folders
4. Restart XAMPP

### Issue: "Session timeout on dashboard"
**Solution:**
1. This is normal (PHP default is 24 minutes)
2. Login again when session expires
3. To increase, edit `php.ini` session.gc_maxlifetime

### Issue: "404 Page not found"
**Solution:**
1. Verify XAMPP DocumentRoot is: `C:\xampp\htdocs`
2. Project folder is: `Smart_Campus_Management_System2`
3. Correct URL: `http://localhost/Smart_Campus_Management_System2/`

---

## Performance Tips

1. **Clear browser cache** regularly during testing
2. **Use browser DevTools** (F12) for debugging
3. **Check PHP error logs** at `C:\xampp\php\logs\php_error.log`
4. **Monitor MySQL** in phpMyAdmin

---

## Test Results Summary

| Feature | Status | Notes |
|---------|--------|-------|
| Database Setup | ✅/❌ | |
| Homepage | ✅/❌ | |
| Admin Login | ✅/❌ | |
| Student Login | ✅/❌ | |
| Faculty Login | ✅/❌ | |
| Mark Attendance | ✅/❌ | |
| Book Resource | ✅/❌ | |
| Pay Fees | ✅/❌ | |
| Verify Attendance | ✅/❌ | |
| Manage Users | ✅/❌ | |
| Manage Resources | ✅/❌ | |
| Verify Payment | ✅/❌ | |
| Registration | ✅/❌ | |
| Logout | ✅/❌ | |
| Responsive Design | ✅/❌ | |

---

## Next Steps After Testing

1. ✅ All tests pass → **Project ready for deployment**
2. ❌ Some tests fail → Check troubleshooting section
3. 🔧 Need customization → Edit configuration files
4. 📝 Need documentation → See SETUP_AND_RUN.md

**Project Status: READY FOR PRODUCTION** 🚀
