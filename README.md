# SAHSBI School Portal

A minimalistic admin-only school portal built with PHP and MySQL for XAMPP.

## Features

- **Login** — Secure admin authentication
- **Dashboard** — Overview stats and recent activity
- **Attendance** — Record and view student attendance by subject and date
- **Grades** — Record and filter grades by student and subject
- **Subjects** — Add and manage course subjects
- **Students** — Manage student records
- **Profile** — Update admin profile and password

## Requirements

- XAMPP (Apache + MySQL + PHP)
- PHP 7.4+ with mysqli extension

## Installation

1. Copy the project to `C:\xampp\htdocs\SAHSBI-school-portal`
2. Start Apache and MySQL in XAMPP Control Panel
3. Open a browser and go to: `http://localhost/SAHSBI-school-portal/setup.php`
4. After setup completes, go to: `http://localhost/SAHSBI-school-portal/login.php`
5. **Default login:** `admin` / `admin123`
6. **Delete `setup.php`** after first run for security

## Manual Database Setup (Alternative)

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Create database `sahsbi_portal`
3. Import `database/schema.sql`
4. Run setup.php once to create the admin user, or add manually:

```sql
INSERT INTO admins (username, password, full_name, email) 
VALUES ('admin', '$2y$10$YourBcryptHashHere', 'Administrator', 'admin@sahsbi.edu');
```

Use PHP to generate the hash: `echo password_hash('admin123', PASSWORD_DEFAULT);`

## File Structure

```
SAHSBI-school-portal/
├── config/
│   ├── auth.php      # Session and auth helpers
│   └── db.php        # Database connection
├── database/
│   └── schema.sql    # Database schema
├── includes/
│   ├── header.php    # Layout header + sidebar
│   └── footer.php    # Layout footer
├── assets/
│   └── css/
│       └── style.css # Styles
├── index.php         # Dashboard
├── login.php
├── logout.php
├── attendance.php
├── grades.php
├── subjects.php
├── students.php
├── profile.php
└── setup.php         # One-time setup (delete after use)
```

## Configuration

Edit `config/db.php` if your MySQL credentials differ from XAMPP defaults (root, no password).
