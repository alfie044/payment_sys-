# Student Guidance Records System

A GitHub-friendly PHP + MySQL project for student profiles, guidance logs, and role-based access.

## What this repository contains
- `index.html`
- `styles.css`
- `app.js`
- `api.php`
- `config.php`
- `database.sql`

## Important note about GitHub
GitHub can store and publish this code repository, but **GitHub Pages cannot run PHP or MySQL**.
This project is meant to be:
- uploaded to GitHub for version control and sharing, and
- deployed to a PHP host or local server such as XAMPP, WAMP, or a PHP hosting service.

## Local setup
1. Put the files in your web root folder.
   - Example for XAMPP: `htdocs/student_guidance_records_system/`
2. Create a MySQL database named `student_guidance_system`.
3. Import `database.sql` into phpMyAdmin.
4. Update `config.php` if your database username or password is different.
5. Open the project through your local server.

## GitHub publishing
1. Create a new GitHub repository.
2. Upload all files from this folder.
3. Commit the files.
4. Add a repository description such as:
   - `Student Guidance Records System using PHP and MySQL`
5. If you deploy the front end separately, note that the PHP API still needs a PHP-capable host.

## Features
- Login and register
- Role-based access control
- Student record management
- Guidance record management
- Admin-only user management
- Search and filter
- Duplicate LRN protection

## Files
- `index.html` — frontend interface
- `styles.css` — styling
- `app.js` — browser logic
- `api.php` — backend API
- `config.php` — database connection and helpers
- `database.sql` — database schema and default admin seed

## Default admin
The SQL file seeds a default admin account.

If you want, you can later change the default admin password hash or create a new admin account in the database.
