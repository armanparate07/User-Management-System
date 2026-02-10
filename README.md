# User Management Dashboard (PHP + PDO)

A user management system built with **PHP**, **PDO**, and **MySQL**, featuring registration, login, role‑based dashboards, and powerful user import/export tools.

---

## Features

- **Authentication**
  - User registration
  - Login and logout
  - Session‑based access control

- **Role‑based dashboards**
  - **Admin dashboard** (`admin_dashboard.php`)
    - Overview of user growth and login activity
    - Recently registered users table
    - Access to import, export, edit, and delete operations
  - **User dashboard** (`user_dashboard.php`)
    - Shows user’s last login time and ID
    - Paginated list of users with roles and basic info

- **User management**
  - Create / edit / delete users (`create.php`, `edit.php`, `delete.php`)
  - Manage name, email, phone, password, role, and status
  - Simple role display helper (Admin / Editor / Viewer / User)

- **Import & Export**
  - **Import users** from CSV (`import.php`)
    - Validate and insert multiple users at once
  - **Export users** (`export.php`)
    - Export as **CSV** (with phone forced as text so Excel doesn’t break it)
    - Export as **PDF** using a custom minimal PDF builder

- **Admin utilities**
  - `setup.php`: initial database setup / table creation
  - `db.php`: central PDO connection file
  - `logout.php`: clean session logout

- **UI**
  - Clean, card‑based dashboards
  - Tables with pagination
  - Minimal but modern layout using HTML/CSS and a bit of JS where needed

---

## Project Structure

Key files:

- `db.php` – Database connection using PDO
- `Auth.php` – Authentication helper / logic
- `Register.php` – User registration handler
- `login.php` – Login form and processing
- `logout.php` – Logout script (session destroy)
- `admin_dashboard.php` – Admin view with metrics and user overview
- `user_dashboard.php` – User dashboard with last login and paginated users
- `create.php` – Create new user
- `edit.php` – Edit existing user
- `delete.php` – Delete user
- `import.php` – Import users from CSV
- `export.php` – Export users as CSV or PDF
- `index.php` – Main entry / router or landing page (depending on how you wired it)
- `setup.php` – Database / table setup helper

---

## Requirements

- PHP 7.x or newer
- MySQL or MariaDB
- Web server (Apache / Nginx / built‑in PHP server)
- Composer (optional, if you later add dependencies)

---

## Installation

1. **Clone or download the project**

```bash
git clone https://github.com/<your-username>/<your-repo>.git
cd <your-repo>
Create a database

In MySQL / MariaDB:

sql
CREATE DATABASE user_dashboard CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
Configure database connection

Edit db.php and update your credentials:

php
$host = 'localhost';
$db   = 'user_dashboard';
$user = 'root';
$pass = '';
Run setup

Open setup.php in your browser:

text
http://localhost/<your-repo>/setup.php
This should create the required tables (users, etc.) as defined in that file.

Create an admin user

Either:

Use the registration flow (Register.php) and then manually update the role to admin in the database, or

Insert an admin user directly with SQL.

Example:

sql
INSERT INTO users (name, email, phone, password, role, status)
VALUES ('Admin User', 'admin@example.com', '9999999999', '<hashed-password>', 'admin', 'active');
Make sure password is a hashed value if your code hashes passwords.

Running the App
If using XAMPP on Windows:

Place the project folder in C:\xampp\htdocs\<your-repo>.

Start Apache & MySQL from XAMPP Control Panel.

Open in browser:

text
http://localhost/<your-repo>/
Login at login.php.

Admins are redirected to admin_dashboard.php.

Other roles can be redirected to user_dashboard.php depending on your logic in Auth.php.

Import / Export Usage
Import users (CSV)
Prepare a CSV file with the required columns (for example: name,email,phone,...).

Visit:

text
http://localhost/<your-repo>/import.php
Upload your CSV and follow the on‑screen instructions.

Export users (CSV / PDF)
Visit:

text
http://localhost/<your-repo>/export.php?type=csv
or

text
http://localhost/<your-repo>/export.php?type=pdf
CSV export:

Includes ID, Name, Email, Phone.

Phone is formatted as text so Excel doesn’t remove leading zeros [file:121].

PDF export:

Minimal custom PDF implementation listing users in columns.

Security Notes
Uses PDO prepared statements for queries to help prevent SQL injection [file:118][file:127].

Sessions are used for login state; make sure session_start() is called where needed.

You should ensure:

Passwords are always hashed (e.g. password_hash() / password_verify()).

Access to admin pages (admin dashboard, import/export, create/edit/delete) is restricted by role checks.

Possible Improvements
Add CSRF tokens on forms (login, register, create/edit).

Add better validation and error handling on import.

Add search and filtering on user lists (by name/email/role).

Add logs/audit trail for admin actions (create/edit/delete/export).
