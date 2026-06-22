# DGTechQA — Hostinger Setup (Your Credentials)

## Your Database Info (already saved in config.php)
- **Host**: localhost
- **Database**: u939956862_dgtechqa  
- **Username**: u939956862_register
- **Password**: ← YOU MUST SET THIS (see Step 2)

---

## Step 1 — Upload All Files
Upload everything in this folder to `public_html` on Hostinger File Manager.

Files to upload:
```
config.php          ← EDIT FIRST (see Step 2)
login.php
register.php
logout.php
get-user.php
auth-check.php
database.sql
.htaccess
index.html
login.html
register.html
dashboard.html
discussions.html
discussions-api.php
discussion-replies-api.php
interviews.html
jobs.html
automation.html
selenium-practice.html
api-testing.html
performance.html
blogs.html
style.css
practice.css
(all other .html files)
```

---

## Step 2 — Update config.php Password

Open `config.php` and replace `YOUR_DB_PASSWORD_HERE`:

```php
$pass = 'YOUR_DB_PASSWORD_HERE';   // <-- your real Hostinger DB password
```

Get it from: **Hostinger hPanel → Hosting → MySQL Databases → your DB → show password**

---

## Step 3 — Import Database

In **Hostinger phpMyAdmin**:
1. Select database: `u939956862_dgtechqa`
2. Click **Import** tab
3. Choose `database.sql` → click **Go**

(If table already exists, this is safe — uses CREATE IF NOT EXISTS)

---

## Step 4 — Test

1. Go to `https://yourdomain.com/login.html`
2. Click **Register** → create your first account
3. Log in → you'll see your dashboard
4. All pages (interviews, jobs, etc.) are protected — login required

---

## Flow
```
login.html  →  login.php  →  session  →  dashboard.html
register.html  →  register.php  →  login.html
Any protected page  →  get-user.php  →  if no session → login.html
logout.php  →  destroys session  →  login.html
```

## Security
- `config.php` is blocked from direct browser access via `.htaccess`
- No demo/test accounts — all users must register
- Passwords are bcrypt hashed
- Session-based auth on every protected page
