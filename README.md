# UniExam — Web-Based Automated University Entrance Examination System
## Deployment Guide for InfinityFree + MySQL

---

## 📁 File Structure

```
entrance_exam/
├── index.php              ← Landing page
├── login.php              ← Student login
├── register.php           ← Student registration
├── logout.php             ← Logout handler
├── database.sql           ← Run this in phpMyAdmin first!
├── .htaccess
│
├── includes/
│   ├── db.php             ← ⚠️ Edit database credentials here
│   ├── auth.php           ← Session helpers
│   └── .htaccess          ← Blocks direct access
│
├── student/
│   ├── dashboard.php      ← Student home
│   ├── exams.php          ← Browse exams
│   ├── take_exam.php      ← Live exam interface
│   ├── result.php         ← Exam result + answer review
│   ├── results.php        ← All results history
│   └── profile.php        ← Edit profile / change password
│
└── admin/
    ├── login.php           ← Admin login
    ├── dashboard.php       ← Admin overview
    ├── students.php        ← Manage registrations
    ├── view_student.php    ← View individual student
    ├── action_student.php  ← Approve / reject student
    ├── subjects.php        ← Manage subjects
    ├── questions.php       ← Manage exam questions
    ├── exams.php           ← Manage examinations
    ├── results.php         ← View all results
    └── academic_years.php  ← Manage academic years
```

---

## 🚀 Step-by-Step Deployment on InfinityFree

### Step 1 — Create your InfinityFree account
1. Go to https://infinityfree.net and sign up
2. Create a hosting account (free)
3. Note your **subdomain** or connect a custom domain

### Step 2 — Create the MySQL Database
1. Log into your **InfinityFree Control Panel**
2. Click **MySQL Databases**
3. Create a new database → note the **database name** (e.g. `epiz_12345678_examdb`)
4. The username and host are shown there too (e.g. host: `sql200.infinityfree.com`)
5. Set a password and note it

### Step 3 — Run the SQL Schema
1. In Control Panel, click **phpMyAdmin**
2. Select your new database on the left
3. Click the **SQL** tab
4. Open `database.sql` from this project, copy all the content
5. Paste it into phpMyAdmin's SQL box and click **Go**
6. You should see all tables created successfully

### Step 4 — Edit Database Credentials
Open `includes/db.php` and update:

```php
define('DB_HOST', 'sql200.infinityfree.com'); // from your control panel
define('DB_USER', 'epiz_XXXXXXX');             // your MySQL username
define('DB_PASS', 'your_password_here');        // your MySQL password
define('DB_NAME', 'epiz_XXXXXXX_examdb');       // your database name
```

### Step 5 — Upload Files
**Option A — File Manager (easiest):**
1. In Control Panel, click **Online File Manager**
2. Navigate to `htdocs/` folder
3. Upload all project files maintaining the folder structure:
   - Upload `index.php`, `login.php`, `register.php`, `logout.php`, `.htaccess`, `database.sql` to `htdocs/`
   - Upload `includes/` folder → `htdocs/includes/`
   - Upload `student/` folder → `htdocs/student/`
   - Upload `admin/` folder → `htdocs/admin/`

**Option B — FTP (FileZilla):**
1. In Control Panel, find your **FTP credentials**
2. Open FileZilla → connect using the FTP host, username, password
3. Drag all project files to the `htdocs/` folder

### Step 6 — Test the Application
Visit your site URL:
- **Homepage:** `http://yoursite.epizy.com/`
- **Student Login:** `http://yoursite.epizy.com/login.php`
- **Admin Login:** `http://yoursite.epizy.com/admin/login.php`

---

## 🔑 Default Admin Credentials

| Field    | Value       |
|----------|-------------|
| Username | `admin`     |
| Password | `Admin@1234`|

⚠️ **Change this password immediately after first login** via phpMyAdmin:
```sql
UPDATE admins SET password = '$2y$10$YOUR_NEW_HASH' WHERE username = 'admin';
```
Generate a hash using: https://bcrypt-generator.com/

---

## 👥 System Roles

### Administrator
- Login at `/admin/login.php`
- Approve or reject student registrations
- Create and manage Academic Years
- Create Subjects and assign time limits
- Add exam Questions (with 4 options + correct answer)
- Create Examinations and link them to subjects
- View all student results and analytics

### Student
- Register at `/register.php`
- Wait for admin approval
- Login at `/login.php`
- Take available timed exams
- View instant results with answer review
- Track exam history and scores

---

## 🔄 Typical Workflow

```
1. Admin sets up Academic Year
2. Admin creates Subjects (e.g. Math, English, Science)
3. Admin adds Questions to each subject
4. Admin creates Examinations (links subject + sets passing score)
5. Student registers → Admin approves
6. Student takes exam (timed, randomized questions)
7. System auto-scores and shows result
8. Admin views results in dashboard
```

---

## ⚙️ Configuration Notes

### PHP Requirements (InfinityFree provides these by default)
- PHP 7.4+ ✅
- MySQLi extension ✅
- Sessions ✅

### InfinityFree Limitations to Know
- No shell/SSH access (use File Manager or FTP)
- MySQL host is NOT `localhost` — use the host from your control panel
- Free plan has resource limits; avoid very large question banks per query
- `.htaccess` is supported (Apache)

### Security Features Included
- Passwords hashed with `password_hash()` (bcrypt)
- Prepared statements to prevent SQL injection
- Session-based authentication with role checks
- Direct folder access blocked via `.htaccess`
- Student status check on every login (pending/rejected cannot log in)

---

## 🛠️ Customization Tips

**Change the system name:**  
Search and replace `UniExam` across all files with your university name.

**Add more admin accounts:**  
In phpMyAdmin, run:
```sql
INSERT INTO admins (username, password, full_name, email)
VALUES ('newadmin', '$2y$10$HASH_HERE', 'Full Name', 'email@example.com');
```

**Change default passing score:**  
Edit the `passing_score` default in `admin/exams.php` (currently 50%).

**Email notifications:**  
InfinityFree supports PHP `mail()`. You can add email notifications in
`register.php` (on successful registration) and `action_student.php` (on approval).

---

## 📞 Support

If you encounter issues:
1. Check that all database credentials in `includes/db.php` are correct
2. Make sure the SQL from `database.sql` was fully executed in phpMyAdmin
3. Verify your files are in the `htdocs/` folder, not a subfolder
4. Check PHP error logs in InfinityFree Control Panel → Error Logs
