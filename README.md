# EditorConnect — Setup Guide

## 📋 Requirements
- XAMPP (PHP 7.4+ / PHP 8.x, MySQL 5.7+, Apache)
- Browser (Chrome, Firefox, Edge)

---

## 🚀 Setup in 3 Steps

### Step 1 — Place Files
Copy the `editorconnect/` folder into:
- **Windows:** `C:\xampp\htdocs\editorconnect\`
- **Mac/Linux:** `/Applications/XAMPP/htdocs/editorconnect/`

### Step 2 — Import Database
1. Start **Apache** and **MySQL** in XAMPP Control Panel
2. Open `http://localhost/phpmyadmin`
3. Click **New** → create database named `editorconnect`
4. Click **Import** → select `database.sql` → click **Go**

### Step 3 — Run Setup Script ⬅️ THIS IS THE KEY STEP
Open your browser and go to:
```
http://localhost/editorconnect/setup.php
```
This script creates all demo users with **correctly hashed passwords** using your server's own PHP. It only needs to be run once.

After setup, click **"Go to Login Page"** — done! ✅

---

## 🔑 Demo Login Credentials

| Role   | Email                       | Password     |
|--------|-----------------------------|--------------|
| Admin  | admin@editorconnect.com     | admin123     |
| Editor | alex@example.com            | password123  |
| Editor | sara@example.com            | password123  |
| Editor | marcus@example.com          | password123  |
| Client | emily@example.com           | password123  |
| Client | david@example.com           | password123  |

> ⚠️ Change passwords before going live!

---

## ❓ Why setup.php instead of SQL passwords?

PHP's `password_hash()` generates a **different hash every time** using a random salt.
Pre-made hashes in SQL files don't work across different PHP versions/servers.
`setup.php` runs `password_hash()` on YOUR server so the hash always matches.

---

## 🔒 Security After Setup
- Delete `setup.php` and `setup.lock` before deploying to production
- Change all demo passwords
- Set a real MySQL password in `config/db.php`

---

## 📁 Project Structure

```
editorconnect/
├── index.php               ← Home page
├── login.php               ← Login
├── register.php            ← Registration
├── logout.php              ← Logout
├── editors.php             ← Browse editors
├── editor_profile.php      ← Public editor profile
├── setup.php               ← ONE-TIME demo data installer ⬅️
├── database.sql            ← Database tables (no user data)
│
├── config/db.php           ← DB connection & constants
├── includes/               ← auth.php, header.php, footer.php
├── editor/                 ← dashboard, profile, portfolio, messages
├── client/                 ← dashboard, profile, messages
├── admin/                  ← dashboard, users, editors, portfolios, messages, reviews
├── ajax/                   ← AJAX search handler
├── assets/css/style.css    ← Main stylesheet (dark theme, ₹ currency)
├── assets/js/main.js       ← JavaScript
└── uploads/                ← portfolios/ and avatars/
```

---

## 🛠️ Troubleshooting

| Problem | Solution |
|---------|----------|
| Login not working | Run `setup.php` first! |
| "No users found" on login | Visit `http://localhost/editorconnect/setup.php` |
| DB connection error | Check `config/db.php` credentials |
| Upload not working | Ensure `uploads/` folder has write permissions |
| Blank/white page | Enable PHP errors or check Apache error log |
