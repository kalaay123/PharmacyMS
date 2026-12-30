# ⚕️ PharmaCare – Pharmacy Management System

**Course:** Web Application Development – PHP & MySQL (CA23s)
**University:** Jamhuriya University of Science & Technology – Faculty of Computer Science & IT
**Deadline:** 30 December 2026 | **Presentation:** Saturday, 2 January 2027

## 👥 Group members
| # | Name | ID |
|---|------|----|
| 1 | casho axmed maxmed | |
| 2 | Abdimajiid maxmed maxmuud| |
| 3 | maxmed cali nuur| |
| 4 | | |

## 📌 Project description
PharmaCare is a full-functional pharmacy management web application built with **PHP (PDO)** and **MySQL**.
The public website shows medicines, categories and announcements read from the database. Staff log in to a
modern dashboard to manage medicines, categories, suppliers, customers, sales (with printable invoices),
announcements and users. Stock is reduced automatically on every sale and low-stock / expiry alerts are shown.

## ✅ Requirement checklist
| Requirement | Where |
|---|---|
| Home page (header, horizontal nav, left sidebar, content, footer) | `index.php`, `includes/public_header.php`, `includes/public_footer.php` |
| External style sheet for all pages | `assets/css/style.css` |
| Connection page | `config/db.php` |
| Registration (auto ID, names, sex, username, password, phone, email, picture, type, status, reset, submit) | `register.php` |
| Dashboard with insert / update / delete for all pages | `dashboard/*.php` |
| Login (username, password, remember me, sign up, forgot password, submit) | `login.php`, `forgot_password.php` |
| Proper logout (destroys session + cookies + token) | `logout.php` |
| Automatic session expiry (5 min) with live countdown + popup | `config/db.php` (`SESSION_TIMEOUT`), `includes/functions.php`, `assets/js/app.js` |
| Sessions & cookies | `start_user_session()`, `require_login()`, `remember_user` / `remember_token` cookies |
| Form validation | server-side in every page + HTML5 attributes |
| All content from database | every page uses SELECT queries |
| SELECT / INSERT / UPDATE / DELETE | all dashboard pages |

## 🔒 Security practices used
Prepared statements (PDO), `password_hash()` / `password_verify()`, CSRF tokens on every form, output escaping,
role-based access (admin / pharmacist / cashier), safe image upload checks, session ID regeneration on login.

## ⚙️ Installation (XAMPP / WAMP)
1. Copy the `pharmacy` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in XAMPP.
3. Open phpMyAdmin → **Import** → choose `database/pharmacy_db.sql` → Go.
4. Check DB settings in `config/db.php` (default: host `localhost`, user `root`, empty password).
5. Open **http://localhost/pharmacy/**

### Default login
| Username | Password |
|---|---|
| `admin` | `Admin@123` |

(The admin account is created automatically the first time `login.php` opens and the users table is empty.)
New public registrations are **Not active** until the admin activates them in *Dashboard → Users*.

## 👤 Roles
- **Admin** – everything, including user management
- **Pharmacist** – medicines, categories, suppliers, customers, sales, announcements
- **Cashier** – sales, customers, medicines (read-only)

## 📁 Structure
```
pharmacy/
├── index.php  login.php  register.php  forgot_password.php  logout.php
├── config/db.php
├── includes/   functions.php, public_header/footer.php, dash_header/footer.php, auth_side.php
├── dashboard/  index, medicines, categories, suppliers, customers, sales, announcements, users, profile
├── assets/     css/style.css, js/app.js
├── uploads/    profiles/, medicines/
└── database/   pharmacy_db.sql
```
