# ClassHub v2 - Classroom Management System

ClassHub v2 is a PHP/MySQL classroom management app with classroom spaces, assignments, announcements, groups, schedules, notifications, and profile settings. Assignments are tracking-only: each member simply marks one done or pending — there is no grading or file submission.

## Stack

PHP 8.1+, MySQL 8.0+, HTML5, CSS3, JavaScript/AJAX

## Quick Setup

### 1. Requirements

- PHP 8.1+
- MySQL 8.0+
- Apache or Nginx
- XAMPP, Laragon, or a native LAMP/WAMP stack

### 2. Database

Run the schema in MySQL or phpMyAdmin:

```sql
SOURCE /path/to/classhub/database/schema.sql
```

### 3. Configuration

Edit `config/database.php` or provide matching environment variables:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'classhub');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_URL', 'http://localhost/classhub');
```

### 4. File Permissions

Uploads live under `public/assets/uploads/`:

```bash
chmod 755 public/assets/uploads/
chmod 755 public/assets/uploads/assignments/
chmod 755 public/assets/uploads/avatars/
```

### 5. Web Server

Preferred Apache virtual host:

```apache
<VirtualHost *:80>
    ServerName classhub.local
    DocumentRoot /var/www/html/classhub/public

    <Directory /var/www/html/classhub/public>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Then add `127.0.0.1 classhub.local` to your hosts file and set `APP_URL` to `http://classhub.local`.

For XAMPP-style setups where Apache serves the project folder itself, the root `.htaccess` rewrites public requests into `public/` and blocks direct access to private folders.

## Project Structure

```text
classhub/
├── public/                    Browser-accessible document root
│   ├── index.php              Root redirect
│   ├── login.php              Authentication
│   ├── register.php           Registration
│   ├── dashboard.php          Main dashboard
│   ├── classrooms.php         Classroom list and create/join actions
│   ├── classroom.php          Single classroom workspace
│   ├── assignments.php        Personal assignment tracker across classrooms
│   ├── announcements.php      Announcement overview
│   ├── groups.php             Group overview
│   ├── settings.php           Profile, password, and classroom settings
│   ├── logout.php             Session destroy
│   ├── api/                   AJAX endpoints
│   └── assets/                CSS, JavaScript, and uploaded files
├── config/
│   ├── database.php           DB connection, constants, upload paths
│   └── app.php                Bootstrap, session, autoload
├── src/
│   ├── models/                UserModel, ClassroomModel, etc.
│   ├── views/layouts/         Shared layout
│   ├── middleware/            AuthMiddleware
│   └── helpers/               Global helper functions
├── database/
│   └── schema.sql             Full schema and seed data
└── .htaccess                  Project-root Apache fallback
```

## Notes

- Keep browser entrypoints, AJAX endpoints, and static assets in `public/`.
- Keep private PHP code in `src/`, `config/`, and `database/`.
- JavaScript in `public/assets/js` is visible to users, so never put secrets there.
- API files in `public/api` should stay thin: authenticate, validate input, call models, return JSON.
