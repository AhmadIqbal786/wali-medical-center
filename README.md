# Wali Medical Center

A complete bilingual (English/Urdu) hospital website with a PHP front controller, MySQL database, secure admin authentication, image uploads, and a live admin dashboard. Every public section is editable from the dashboard without touching source code.

## Requirements

- PHP 8.0 or newer with PDO MySQL
- MySQL 8.0+ or MariaDB 10.4+
- Apache with `mod_rewrite`, Nginx, or the PHP built-in development server
- PHP `post_max_size` of at least `12M` for 8 MB image uploads, and a `public/uploads/` directory writable by PHP

## Quick start

```powershell
Copy-Item .env.example .env
php install.php --setup
php -S localhost:8000 -t public router.php
```

Open:

- Website: `http://localhost:8000`
- Admin login: `http://localhost:8000/admin/login`

Admin credentials (set in `.env` before running setup):

- Email: `admin@walimedicalcenter.com`
- Password: the `ADMIN_PASSWORD` you set in your `.env` file

`install.php --setup` creates the configured database if the MySQL user has `CREATE DATABASE` permission. If it does not, create the database manually first:

```sql
CREATE DATABASE wali_medical_center CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then update `.env` with the correct database host, port, name, user, and password before running setup again. Make sure `public/uploads/` is writable by PHP.

## Configuration

Copy `.env.example` to `.env` and update these values before deployment:

```ini
SITE_URL=https://your-domain.com
APP_TIMEZONE=Asia/Karachi

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=wali_medical_center
DB_USER=wali_user
DB_PASS=change-this-database-password

ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=change-this-long-password
ADMIN_NAME=Administrator
```

Run `php install.php --setup` again after changing the admin email or password.

## What is included

### Public website

- Home, About Us, Doctors, individual doctor profile pages, Doctor Timings, Services, Laboratory, Pharmacy, Book Appointment, and Contact Us
- Mobile-first responsive design with smooth hover and entrance animations
- English/Urdu language switcher; all major content has editable Urdu fields
- Hero, welcome, specialties, services, lab, pharmacy, testimonials, opening hours, location/map, contact, emergency contact, and social links
- SEO-friendly URLs, canonical tags, Open Graph metadata, JSON-LD structured data, `sitemap.xml`, and `robots.txt`

### Admin dashboard

- Secure login with `password_hash()`/`password_verify()`, httpOnly session cookies, CSRF tokens, origin checks, rate-limited login, and logout
- Dashboard counts for active doctors, total appointments, pending requests, and confirmed requests
- Doctor CRUD with bilingual fields, photo upload, qualifications, experience, biography, services, phone, email, and active status
- Schedule manager with days, start/end times, morning/evening shifts, availability, and automatic public updates
- Service manager with doctor linking, icon selection, bilingual text, and ordering
- Appointment management: confirm, cancel, complete, or delete requests. Appointments are never displayed publicly.
- Testimonials manager with bilingual content, rating, ordering, and publish status
- Website content editor for homepage, about, lab, pharmacy, contact/footer, and SEO fields
- Contact message inbox with unread status, mark-read, and delete actions
- Media library with image upload, copy URL, and delete
- Change password page

### Real availability rules

Appointment time slots are generated from each doctor's schedule in 30-minute intervals. Admin-managed unavailable days/shifts are excluded, previously requested pending or confirmed slots are blocked, and past times on the current day are hidden. Both the browser and server validate the selected slot.

## Project structure

```text
index.php               PHP front controller, security headers, error handling
router.php              Router for the PHP built-in development server
schema.sql              MySQL schema
install.php             CLI installer shortcut
lib/config.php          Environment and path configuration
lib/db.php              PDO MySQL connection and bootstrap
lib/install.php         Schema creation and idempotent seed data
lib/routes.php          Pages, API routes, uploads, SEO endpoints
lib/auth.php            Database sessions and login rate limiting
lib/http.php            Cookies, CSRF, body parsing, response helpers
lib/security.php        Password hashing and token utilities
lib/data.php            Read helpers and appointment availability logic
lib/i18n.php            Translation resolver
lib/i18n_data.php       English/Urdu UI dictionary
lib/ui.php              Icons and shared UI helpers
templates/public.php    Public website templates
templates/admin.php     Admin dashboard templates
public/index.php        Web-root entry point for Apache/Nginx
public/.htaccess        Apache rewrite rules
public/styles.css       Complete responsive design system
public/app.js           Public interactions and appointment form
public/admin.js         Admin upload and form interactions
public/images/          Initial hospital photography and logo
public/uploads/         Dashboard uploaded images
```

The original Node.js files (`server.js`, `src/`, and `data/wali.db`) are retained only as legacy reference. They are not used by the PHP app and can be removed after the migration is verified. `package.json` is kept only to expose the PHP commands below.

## Deployment

### Apache

Set the website document root to the `public/` directory, not the project root:

```apache
DocumentRoot /var/www/wali-medical-center/public
<Directory /var/www/wali-medical-center/public>
    AllowOverride All
    Require all granted
</Directory>
```

`public/.htaccess` serves existing assets directly and sends all other requests to the PHP front controller. Keep `lib/`, `templates/`, `.env`, and `schema.sql` outside the public document root.

### Nginx

```nginx
root /var/www/wali-medical-center/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ ^/uploads/.*\.(php|phtml|phar)$ {
    deny all;
}

location ~ \.php$ {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}
```

### Checklist

1. Set `SITE_URL` to your public HTTPS domain.
2. Set strong `ADMIN_EMAIL` and `ADMIN_PASSWORD` values.
3. Run `php install.php --setup` once on the server.
4. Point the web server document root at `public/`.
5. Keep `public/uploads/` persistent and backed up, along with the MySQL database.
6. Use HTTPS so session and CSRF cookies are marked `Secure` automatically.
7. Remove or block public access to legacy `src/`, `data/`, and `.env`.

## Admin editing notes

- Doctor qualifications, experience, credentials, schedules, and personal details are intentionally blank, so profiles display a localized "Information coming soon" message. Add only verified information from the dashboard.
- `php install.php --setup` only inserts missing seed records; it never overwrites public content or doctor details you edited in the dashboard. It does refresh the configured admin account password.
- Initial contact phone, WhatsApp, Gmail, Facebook, TikTok, maps URL, and emergency number are empty placeholders. Add them from **Website Content → General Content**.
- Initial testimonials are clearly marked samples. Replace them from **Testimonials**.
- Stock hospital images are initial placeholders. Replace any of them from **Media** or the content editor.

## Commands

```powershell
php install.php --setup   # Create the database, schema, and seed content
php install.php --reset   # Drop the configured database
php -S localhost:8000 -t public router.php   # Start development server
```
