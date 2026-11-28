# AutoCare Pro

Vehicle service booking and management site built with PHP 8+, MySQL, PDO, Bootstrap 5 and Bootstrap Icons for XAMPP.

## Project layout

```text
app/
  config/config.php       Database, garage and SMTP settings; shared auth and CSRF helpers
  functions/              Reusable booking notification logic
  includes/               Shared page header and footer
  .htaccess               Prevent direct web access to application code
public/                   Web pages and assets; set Apache DocumentRoot here for deployment
  admin/                  Fixed-admin login, dashboard and management pages
  customer/               Customer dashboard, vehicles and bookings
  assets/css/style.css    Responsive styles
  index.php               Public home page, service prices, garage contact and directions
database/
  schema.sql              Complete structure and starter service data for a fresh database
  update_services.sql     Non-destructive service/payment update for an existing database
README.md
```

## Run with XAMPP

1. Start Apache and MySQL in the XAMPP control panel. This project is configured for Apache port 8080 and the URL `http://localhost:8080/Auto.Care.Pro/public/`.
2. In phpMyAdmin, import `database/schema.sql` for a fresh database. It creates `autocare_pro`, tables, and the eight approved services.
3. For an existing installation, select `autocare_pro` in phpMyAdmin and import `database/update_services.sql`. It adds cash-payment attribution and inserts or updates the approved services without dropping tables or bookings.
4. For an existing installation, import `database/add_booking_services.sql` after the services update. It adds per-booking service snapshots and backfills existing one-service bookings.
5. Configure `AUTOCARE_DB_HOST`, `AUTOCARE_DB_NAME`, `AUTOCARE_DB_USER`, and `AUTOCARE_DB_PASS` as environment variables if your MySQL settings differ from the local XAMPP defaults.
6. Garage address, phone, email and Google Maps directions are configured in `app/config/config.php`.
7. Create or change the single admin account from PowerShell:

   ```powershell
   cd C:\xampp\htdocs\Auto.Care.Pro
   C:\xampp\php\php.exe scripts\set_admin.php
   ```

   Enter the admin email and password when prompted. The password prompt is hidden, the password is hashed with PHP `password_hash()`, and only the hash is saved. Running the command again safely updates the fixed admin account (`id = 1`). There is no admin registration page. Do not store the plaintext password or SMTP credentials in public files.
8. Optional admin-only booking email: install PHPMailer in the project root with Composer and set `AUTOCARE_SMTP_HOST`, `AUTOCARE_SMTP_PORT`, `AUTOCARE_SMTP_USER`, `AUTOCARE_SMTP_PASS`, and `AUTOCARE_SMTP_FROM`. Notifications go only to `GARAGE_EMAIL`; customers are never emailed.

## Included functionality

- Public service catalogue, prices, garage location, contact links and directions.
- Customer registration/login, private vehicle list, service booking and booking/payment status.
- Separate single-admin login, customer list, dashboard, service and price management, booking status changes, and cash payment recording with admin attribution.
- PDO prepared statements, password hashing, session role checks, CSRF tokens, server-side input validation and HTML escaping.
- Cash payment at the service centre only; no home service or online payment.

Use HTTPS in production. The `app/` and `database/` directories deny direct access when Apache allows `.htaccess` overrides. For a production virtual host, set its document root to `public/`.
