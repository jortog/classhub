# ClassHub — Classroom Management System
**PUP CCIS · COMP 018 Web Development**

## Stack
PHP · MySQL · HTML5 · CSS3 · JavaScript (AJAX) · Bootstrap 5

---

## Quick Setup

### 1. Requirements
- PHP 8.1+
- MySQL 8.0+
- Apache / Nginx with mod_rewrite
- XAMPP / Laragon / native LAMP stack

### 2. Database
```sql
-- In MySQL client or phpMyAdmin, run:
SOURCE /path/to/classhub/database/schema.sql
```

### 3. Configuration
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'classhub');
define('DB_USER', 'root');         // ← your MySQL user
define('DB_PASS', '');             // ← your MySQL password
define('APP_URL', 'http://localhost/classhub');
```

### 4. File Permissions
```bash
chmod 755 assets/uploads/
chmod 755 assets/uploads/assignments/
chmod 755 assets/uploads/avatars/
```

### 5. Virtual Host (recommended)
```apache
<VirtualHost *:80>
    ServerName classhub.local
    DocumentRoot /var/www/html/classhub
    <Directory /var/www/html/classhub>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Then add `127.0.0.1 classhub.local` to `/etc/hosts`.

---

## Demo Accounts

| Role       | Email                      | Password    |
|------------|----------------------------|-------------|
| Instructor | instructor@classhub.edu    | Admin@123   |
| Student    | angel@classhub.edu         | Student@123 |
| Student    | marco@classhub.edu         | Student@123 |
| Student    | sofia@classhub.edu         | Student@123 |

---

## Project Structure
```
classhub/
├── config/
│   ├── database.php       ← DB connection + constants
│   └── app.php            ← Bootstrap, session, autoload
├── src/
│   ├── models/            ← UserModel, SubjectModel, etc.
│   ├── views/layouts/     ← main.php master layout
│   ├── middleware/        ← AuthMiddleware
│   └── helpers/           ← functions.php utilities
├── assets/
│   ├── css/app.css        ← Full design system stylesheet
│   ├── js/app.js          ← AJAX, calendar, search, notifications
│   └── uploads/           ← student file submissions + avatars
├── api/
│   ├── notifications.php  ← Bell icon polling endpoint
│   ├── upcoming.php       ← Upcoming assignments widget
│   └── search.php         ← Global search endpoint
├── database/
│   └── schema.sql         ← Full schema + seed data
├── index.php              ← Root redirect
├── login.php              ← Authentication
├── register.php           ← Student registration
├── dashboard.php          ← Main dashboard
├── assignments.php        ← Assignment management + submissions
├── announcements.php      ← Announcements
├── groups.php             ← Group management
├── subjects.php           ← Subject list + detail
├── grades.php             ← Grade book
├── settings.php           ← Profile + password
├── logout.php             ← Session destroy
└── .htaccess              ← Apache security config
```

---

## Features

### Instructor
- Post and manage assignments (with file attachments, deadlines, points)
- Grade student submissions with feedback
- Post pinned or regular announcements per subject
- Create and manage study groups, add/remove members
- View grade book across all subjects
- Real-time notification push to students

### Student
- View enrolled subjects, upcoming deadlines, task progress
- Submit assignments via file upload or drag-and-drop
- View grades and feedback per assignment
- Receive notifications for new assignments, announcements, grades
- Browse group membership

### Both
- Secure login / registration with CSRF protection
- Real-time global search (subjects, assignments, announcements)
- Interactive calendar widget with today highlight
- Upcoming assignments widget in right panel
- Notification bell with mark-as-read
- Responsive design (desktop / tablet / mobile)
- Profile settings, avatar upload, password change

---

## Security
- PDO prepared statements (no raw SQL)
- CSRF token on all mutations
- bcrypt password hashing (cost=12)
- Session: httponly, SameSite=strict, 300s regeneration
- XSS: `e()` wrapper on all output
- File upload: extension whitelist, 10MB cap, random filename
- Role-based access control on every page and AJAX endpoint
- Security headers via PHP + .htaccess
