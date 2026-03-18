# Universal Power House — Complete Setup Guide

## What's Included

```
/                          → Public website (HTML/CSS/JS)
/admin/                    → Admin panel (PHP — password protected)
/member/                   → Member portal (PHP — session protected)
/backend/                  → Backend logic (PHP APIs)
/database/schema.sql       → MySQL database schema
/assets/                   → CSS, JS, images, videos, invoices
```

---

## Step 1 — Upload to Hostinger

1. Log into Hostinger → File Manager or use FTP
2. Upload **all files** to `public_html/`
3. Your site root should be: `public_html/index.html`

---

## Step 2 — Create MySQL Database

In Hostinger control panel → **MySQL Databases**:

1. Create database: `universal_powerhouse`
2. Create database user with full privileges
3. Note down: Host, DB name, Username, Password

---

## Step 3 — Import Schema

In **phpMyAdmin**:
1. Select your database
2. Click **Import** → Choose `database/schema.sql`
3. Click **Go**

This creates all 11 tables with default data (plans, trainers, admin user).

---

## Step 4 — Configure Database Credentials

Edit `backend/config/db.php`:

```php
define('DB_HOST',    'localhost');          // Usually localhost on Hostinger
define('DB_NAME',    'your_db_name');
define('DB_USER',    'your_db_user');
define('DB_PASS',    'your_db_password');
```

---

## Step 5 — Change Admin Password

**IMPORTANT** — Default credentials are:
- Email: `admin@uphgym.com`
- Password: `Admin@123`

Change immediately via phpMyAdmin:

```sql
UPDATE admins
SET password_hash = '$2y$12$YOUR_NEW_HASH'
WHERE email = 'admin@uphgym.com';
```

Generate hash with PHP:
```php
echo password_hash('YourNewPassword', PASSWORD_BCRYPT, ['cost'=>12]);
```

Or use the admin panel once logged in.

---

## Step 6 — Set App URL (optional)

In `backend/config/db.php`:
```php
define('APP_URL', 'https://www.universalpowerhouse.com');
```

---

## Admin Panel

| URL | Purpose |
|-----|---------|
| `/admin/login.php` | Admin login |
| `/admin/dashboard.php` | Overview, stats, recent activity |
| `/admin/members.php` | Add/manage members, record payments |
| `/admin/plans.php` | Create/edit membership plans |
| `/admin/payments.php` | Payment history, record payments |
| `/admin/attendance.php` | Mark daily attendance |
| `/admin/trainers.php` | Manage trainer profiles |
| `/admin/leads.php` | View & follow up leads from popup |
| `/admin/invoices.php` | View & download all invoices |

---

## Member Portal

| URL | Purpose |
|-----|---------|
| `/member/login.php` | Member login (phone + password) |
| `/member/dashboard.php` | Plan info, attendance, payments |
| `/member/attendance.php` | Full attendance history |
| `/member/payments.php` | Payment history + invoice downloads |

**Default member password** = their registered phone number (admin can change).

---

## API Endpoints

| Endpoint | Method | Auth | Purpose |
|----------|--------|------|---------|
| `/backend/api/create_lead.php` | POST | Public | Popup form submission |
| `/backend/api/create_contact.php` | POST | Public | Contact form |
| `/backend/api/create_member.php` | POST | Admin | Add member |
| `/backend/api/update_member.php` | POST | Admin | Edit member |
| `/backend/api/delete_member.php` | POST | Admin | Delete/deactivate member |
| `/backend/api/create_plan.php` | POST | Admin | Create/edit plan |
| `/backend/api/create_payment.php` | POST | Admin | Record payment + auto-invoice |
| `/backend/api/mark_attendance.php` | POST | Admin | Mark attendance (single/bulk) |
| `/backend/api/create_trainer.php` | POST | Admin | Add/edit trainer |
| `/backend/api/update_lead.php` | POST | Admin | Update lead status |
| `/backend/auth/admin_login.php` | POST | Public | Admin authentication |
| `/backend/auth/member_login.php` | POST | Public | Member authentication |
| `/backend/auth/logout.php` | GET | - | Destroy session |

---

## Invoice System

Invoices are auto-generated as styled HTML files when a payment is recorded.

- Stored at: `assets/invoices/UPH-YYYY-NNNNN.html`
- Viewable and printable directly in browser
- Path stored in `invoices.pdf_path` column

---

## Security Checklist

- [ ] Change default admin password
- [ ] Use strong DB credentials  
- [ ] Enable HTTPS (Hostinger provides free SSL — enable in panel)
- [ ] Verify `.htaccess` is uploaded and working
- [ ] Keep `database/schema.sql` — remove after setup or keep for backup
- [ ] Set `display_errors = Off` (done automatically via `.htaccess`)

---

## Troubleshooting

**500 Error:** Check DB credentials in `backend/config/db.php`  
**Blank page:** Enable PHP error logging; check `error_log` file  
**Session issues:** Ensure `session.cookie_httponly` is supported by your PHP version  
**PDF path 404:** Verify `assets/invoices/` directory exists and is writable (chmod 755)

---

## Tech Stack

- **Frontend:** Static HTML5 + CSS3 + Vanilla JS  
- **Backend:** PHP 8.x (no frameworks — pure PDO)  
- **Database:** MySQL 8.0  
- **Hosting:** Hostinger Shared Hosting compatible  
- **Invoice:** HTML (browser-printable as PDF)
