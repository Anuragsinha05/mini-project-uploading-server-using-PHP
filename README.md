# Task Management System

A small PHP/MySQL web app for tracking projects, tasks and the time people spend on them. There are three roles:

- **Admin**: manages users and sees every project.
- **Project Manager**: manages their own projects and tasks, and prints reports.
- **Employee**: logs progress on the tasks of projects they are assigned to.

## Requirements

- PHP 7.2 or newer with the `mysqli` extension (using `mysqlnd`, the default)
- MySQL or MariaDB
- A web server that runs PHP, for example Apache through XAMPP

## Setup

1. Put this folder in your web root, for example `htdocs/task_management_system`.
2. Create the database and import the dump, either in phpMyAdmin (create `tms_db`, then import `database/tms_db.sql`) or from a terminal in the project folder:

   ```bash
   mysql -u root -p -e "CREATE DATABASE tms_db CHARACTER SET utf8mb4"
   ```

   ```bash
   mysql -u root -p tms_db < database/tms_db.sql
   ```

3. Set your database host, user, password and name in `db_connect.php`.
4. Make sure the web server can write to `assets/uploads/`.
5. Set the admin password. The dump has one account, `admin@example.com`, which cannot log in until you do this. In a terminal in the project folder, run the script below; it asks for the password.

   ```bash
   php set_admin_password.php
   ```

6. Open the app in a browser, for example `http://localhost/task_management_system`.

Change the account's email in the app after you log in.

## Notes

- Login and role checks are in `auth.php`. A new `ajax.php` action must be added to the `$rules` list in `ajax.php`, and a new page to the `$pages` list in `index.php`, or it is refused.
- Passwords are stored with `password_hash()`. Accounts that still have an old MD5 hash are upgraded the next time they log in.
- Uploaded images must be JPG, PNG, GIF or WEBP and at most 5 MB. PHP's own `upload_max_filesize` and `post_max_size` settings may set a lower limit.
