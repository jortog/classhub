# ClassHub

ClassHub is a PHP/MySQL classroom management app for section-based classrooms. Students join one classroom with a code, then access that section's semesters, subjects, schedules, assignments, announcements, groups, and profile settings.

Assignments are tracking-only: members mark their own work done or pending. There are no grades, submissions, notifications, or file uploads.

## Requirements

- XAMPP with Apache, PHP 8.1+, and MySQL/MariaDB
- A browser

## Run With XAMPP

1. Copy or keep the project at:

   ```text
   C:\xampp\htdocs\classhub
   ```

2. Start XAMPP Control Panel.

3. Start `Apache` and `MySQL`.

4. Open phpMyAdmin:

   ```text
   http://localhost/phpmyadmin
   ```

5. Import the database:

   - Open the `Import` tab.
   - Choose `database/schema.sql`.
   - Click `Import`.

   The SQL file creates the `classhub` database and inserts demo data.

6. Confirm the default local settings in `config/database.php`:

   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'classhub');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('APP_URL', 'http://localhost/classhub');
   ```

7. Open the app:

   ```text
   http://localhost/classhub
   ```

## Demo Login

All seeded users use:

```text
Password: Admin@123
```

Demo accounts:

```text
john@classhub.edu
angel@classhub.edu
marco@classhub.edu
sofia@classhub.edu
carl@classhub.edu
```

`john@classhub.edu` is the seeded classroom admin.

## Project Structure

```text
classhub/
  public/                 Browser entrypoints and static assets
    api/                  AJAX endpoints
    assets/css/app.css    Shared application stylesheet
    assets/js/app.js      Shared browser JavaScript
  config/                 App bootstrap and database settings
  src/
    helpers/              Shared helper functions
    middleware/           AuthMiddleware
    models/               Database access classes
    views/layouts/        Shared authenticated layout
  database/schema.sql     Current schema and seed data
  .htaccess               Root Apache fallback into public/
```

## Notes

- The preferred Apache document root is `public/`, but the root `.htaccess` also supports opening `http://localhost/classhub` from XAMPP's default `htdocs` folder.
- Keep private PHP code in `config/`, `src/`, and `database/`.
- Keep browser-accessible pages, AJAX endpoints, CSS, and JavaScript in `public/`.
- There is no build step or dependency install step.
