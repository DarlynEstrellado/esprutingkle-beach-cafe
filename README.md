# Esprutingkle Beach Cafe — Reservation & Virtual Walkthrough System

Full-stack **PHP + MySQL (MariaDB) + Vanilla JavaScript** web application for **Esprutingkle Beach Cafe**, located in **Villavert - Jimenez, Hamtic, Antique**.

## Official Cafe Details
- **Location:** Villavert - Jimenez, Hamtic, Antique
- **Phone:** `09209384106`
- **Email:** `esprutingkle@yahoo.com.ph`
- **Facebook:** https://www.facebook.com/profile.php?id=100092567320759

## Features Included
1. **Landing Page (`index.php`)**:
   - Hero section featuring real Hamtic sunset and beachfront photos.
   - **7-Stop Interactive Virtual Walkthrough**: Uses authentic `SCENERY` photos with clickable hotspot pins, auto-tour mode, fullscreen lightbox, and one-click **"Reserve This Spot"**.
   - **6 Bookable Beachfront Spaces**: 2nd-Floor Bamboo Nipa Loft, Beachfront Sea-View Tables, Palm-Shaded Umbrella Lounge, Nipa Cafe Bar & Indoor Lounge, Starlit Night Garden & Family Deck, and Sunset Barkada & Celebration Area.
   - **Complete 22-Category Digital Menu**: Built directly from every photo in `ESPRUTINGKLE_MENU` (115+ food, grill, pasta, breakfast, coffee, frappe, shake, juice, pitcher, soda & alcoholic drink items) with live search, category photo strip, bestseller filter, and optional **Pre-Order Bag**.
   - **Scenery & Customers Album Gallery**: Browse all 22 scenery photos and 8 customer album photos.
   - **Real-Time Slot Availability & Online Reservation**.
2. **Verified Gmail Authentication (`auth.php`)**:
   - Strictly validates `@gmail.com` sign-up and login.
   - Secure bcrypt password hashing (`password_hash`) + 6-digit email verification code (OTP) + password reset.
   - Built-in **pure PHP Gmail SMTP (STARTTLS)** mailer plus **Local Preview Mode** (`email_logs` table) so you can test the full OTP verification flow immediately without SMTP credentials.
3. **Customer Portal (`customer.php`)**:
   - Track reservations (`Pending`, `Confirmed`, `Checked-In`, `Completed`, `Cancelled`), reference codes, admin notes, pre-ordered dishes, cancel upcoming bookings, and edit profile.
4. **Admin Dashboard (`admin.php`)**:
   - Live KPIs, reservation filter & approval workflow (emails customer updates), full **Menu CRUD** (add/edit/toggle sold-out/delete across all 22 categories), beachfront zone management, registered customer directory, and Gmail OTP & email outbox viewer.

## Quick Setup (XAMPP / Laragon + MySQL)
1. Start **MySQL / MariaDB** in **XAMPP Control Panel** or **Laragon**.
2. Configure MySQL credentials in `config/config.php` if yours differ from XAMPP defaults (`127.0.0.1`, user `root`, blank password).
3. Initialize the MySQL database & seed all 22 menu boards, 6 zones, and 7 walkthrough stops by either:
   - Running `C:\xampp\php\php.exe setup.php` from this folder, **OR**
   - Running the PHP server (`C:\xampp\php\php.exe -S 127.0.0.1:8080`) and visiting `http://127.0.0.1:8080/setup.php` in your browser, **OR**
   - Copying this project into `C:\xampp\htdocs\esprutingkle-beach-cafe` and visiting `http://localhost/esprutingkle-beach-cafe/setup.php`.
   - *(You can also import `database/schema.sql` directly in phpMyAdmin!)*

## Default Verified Demo Accounts
- **Admin:** `esprutingkle.admin@gmail.com` / `Admin@1234`
- **Customer:** `guest.antique@gmail.com` / `Guest@1234`

## Enabling Live Gmail SMTP Delivery
Open `config/config.php` and update:
```php
define('SMTP_ENABLED', true);
define('SMTP_USERNAME', 'yourcafe@gmail.com');
define('SMTP_PASSWORD', 'your-16-char-google-app-password');
define('DEV_MAIL_PREVIEW', false);
```
