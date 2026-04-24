# 📚 Online Library Management System

A simple PHP/MySQL library management web application with separate admin and user interfaces. This README is tailored to the project present in this repository and follows the style of the example you provided.

---

## Overview

This project provides a minimal online library management system. Typical features include user registration/login, book listing, book issue/return, admin management of books/authors/categories, and basic search/availability checks.

The repository layout already contains an admin interface (under `library/admin/`) and a user-facing front (under `library/`). The project is implemented with PHP (plain PHP files) and uses a MySQL database (SQL dump included under `SQL file/library.sql`).

---

## Key Features

- Admin dashboard for managing books, categories, authors, and issued books
- Student/user signup and login
- Book listing, search, and availability checks
- Issue and return workflow (admin issues books to students)
- User profile and password change/reset pages
- Simple file-based assets (CSS/JS/images) included under `assets/` and `admin/assets/`

---

## Project Structure

```
Online Library Management System/
├── read me.txt                       # original text file
├── README.md                         # (this file)
├── library/                          # main web app
│   ├── admin/                        # admin pages (manage books, authors, categories)
│   ├── assets/                       # public assets (css, js, images)
│   ├── includes/                      # shared header/footer and config (config.php)
│   ├── index.php                     # public homepage / login
│   ├── signup.php                    # user registration
│   ├── dashboard.php                 # user dashboard
│   └── ...                           # other user pages
├── SQL file/
│   └── library.sql                   # database dump to create schema & seed data
```

Files of interest to configure before running:
- `library/includes/config.php` — set your DB connection details here.
- `SQL file/library.sql` — import this into your MySQL database to create tables and sample data.

---

## Quick Setup (Windows / XAMPP)

Prerequisites:
- PHP 7.0+ (XAMPP is convenient on Windows)
- MySQL / MariaDB (bundled with XAMPP)

Steps:

1. Place the project folder in your web server document root. With XAMPP, copy the whole `"Online Library Management System"` folder into `C:\xampp\htdocs\`.

2. Start Apache and MySQL using the XAMPP Control Panel.

3. Create a MySQL database and import the SQL file:

```powershell
# from PowerShell (run as Administrator if needed)
# create a database named `library_db` then import (replace root with your DB user)
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p library_db < "$(Resolve-Path 'SQL file/library.sql')"
```

You can also import via phpMyAdmin: open http://localhost/phpmyadmin, create a new database (e.g. `library_db`) then use Import → choose `SQL file/library.sql`.

4. Update database connection in `library/includes/config.php`.

Typical config variables to set in `config.php`:

- DB_HOST (usually `localhost`)
- DB_USER (e.g. `root`)
- DB_PASS (your MySQL password)
- DB_NAME (e.g. `library_db`)

5. Open the app in your browser. If you placed the folder in `htdocs` and renamed it to `library`, visit:

```
http://localhost/Online Library Management System/library/
```

or adjust the URL to match the folder name and server configuration.

---

## Permissions / Uploads

If the application allows uploading book images, make sure the folders that store images (e.g. `library/bookimg/` and `library/admin/bookimg/`) are writable by the web server user. On Windows with XAMPP this is typically not required, but on Linux you may need:

```bash
# on Linux only (example)
sudo chown -R www-data:www-data /var/www/html/your-project-folder
sudo find /var/www/html/your-project-folder -type d -exec chmod 755 {} \;
sudo find /var/www/html/your-project-folder -type f -exec chmod 644 {} \;
```

---

## Admin / Default Accounts

If the SQL dump includes seeded admin accounts, check `SQL file/library.sql` for the initial admin username / password. If not present, create an admin user via the `reg-students.php` or `admin/reg-students.php` pages (if available), or insert a row directly into the users table.

---

## Security Notes & Suggestions

- This project appears to be a simple PHP app. For production use, consider:
  - Using prepared statements (mysqli or PDO) to prevent SQL injection.
  - Using HTTPS (TLS) in production.
  - Properly validating and sanitizing all user input and uploaded files.
  - Storing passwords using a secure hashing algorithm (password_hash / password_verify in PHP).
  - Implementing rate limiting and CSRF protections.

---

## Extending the Project (Ideas)

- Replace raw PHP pages with an MVC structure or a lightweight framework (Laravel, Slim)
- Add pagination and advanced search filters for books
- Add email notifications for issued books or overdue reminders
- Add role-based access control (fine-grained permissions)
- Improve UI using a modern frontend framework or Bootstrap theme

---

## Where to Look (useful files)

- `library/includes/config.php` — database connection and site config
- `library/index.php` / `library/signup.php` / `library/login.php` — auth flow
- `library/admin/manage-books.php` — admin book CRUD (create/edit/delete)
- `SQL file/library.sql` — schema and seed data

---

## License

This project does not include an explicit license file in the repository. If you want to open-source it, consider adding an MIT or other suitable license file.

---