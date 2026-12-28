# KTV RUSH — Booking & Management System

A complete, database-driven KTV booking and management system built with PHP, MySQL/MariaDB, and PDO.
No frameworks — plain PHP, HTML5, CSS3, and vanilla JavaScript.

---

## Requirements

- **PHP 8.1+** with extensions: `pdo`, `pdo_mysql`, `mbstring`, `session`, `json`
- **MariaDB 10.5+** or **MySQL 8+**
- A web server (Apache) **or** PHP built-in server (`php -S`)

---

## Installation

### 1. Create the database

```bash
mysql -u root -p -e "CREATE DATABASE ktv_rush CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p ktv_rush < database/ktv_rush_original_export.sql
```

The SQL export creates all tables, views, indexes, constraints, and seed data.
**Do not modify the schema** — the application is designed around it.

### 2. Configure database credentials

Edit `config/config.php`:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ktv_rush');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

Or use environment variables: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_TIMEZONE`.

### 3. Run the application

**Option A — PHP built-in server (recommended for development):**

```bash
cd ktv-rush
php -S localhost:8000
```

Then open:
- Public site: http://localhost:8000/public/
- Staff portal: http://localhost:8000/staff/
- Manager portal: http://localhost:8000/manager/

**Option B — Apache:**

Point the document root at the `ktv-rush/` directory. Ensure `public/`, `staff/`, and `manager/` are accessible.

---

## Initial Accounts

The SQL export includes seed accounts. **Change these passwords after first login.**

| Role   | Email               | Notes |
|--------|---------------------|-------|
| Admin  | admin@ktvrush.ph    | Full system access |
| Staff  | staff@ktvrush.ph    | Front desk operations |
| Staff  | staff2@ktvrush.ph   | Front desk operations |
| Client | client@ktvrush.ph   | Customer account |
| Client | ben@ktvrush.ph      | Customer account |

If you need to reset a password, use the Manager → Users page, or generate a hash:

```bash
php -r "echo password_hash('yourpassword', PASSWORD_BCRYPT), PHP_EOL;"
```

And update the `password_hash` column in the `users` table.

---

## Features

### Public Website
- Browse rooms by category, capacity, and hourly rate
- Real-time availability checking (date + time + duration)
- Customer registration and login
- Room reservation with server-side validation
- View own bookings, invoices, and payment history
- Cancel bookings (with automatic refund/fee logic per business rules)

### Staff Portal
- Dashboard: today's bookings, pending approvals, active sessions
- Booking management: confirm, check-in, start session, cancel, record deposits
- Session management: extend sessions, check out, track overtime
- Billing: generate invoices, record payments (cash/GCash/card/bank), void payments
- Reports: booking report, payment report with CSV export

### Manager Portal
- Dashboard: revenue, bookings, utilization, status distribution
- Room management: add/edit rooms, categories, amenities, status
- User management: create/edit users, assign roles, activate/deactivate
- Maintenance: report issues, resolve, track history
- Settings: business info, booking policy, cancellation policy, billing/tax
- Reports: revenue, room utilization, staff operations, customer history — all CSV-exportable

---

## Business Rules (from `system_settings`)

| Setting | Default | Description |
|---------|---------|-------------|
| `deposit_percent` | 30% | Deposit as % of room charge |
| `min_deposit` | ₱300 | Minimum deposit |
| `tax_percent` | 12% | VAT on room/extension/overtime |
| `cancellation_window_hours` | 6h | Free cancellation window |
| `cancellation_fee_percent` | 50% | Fee on late cancellations |
| `grace_minutes` | 5 min | Overtime grace period |
| `overtime_increment_minutes` | 30 min | Overtime billing increment |
| `min_advance_minutes` | 30 min | Minimum booking lead time |
| `max_booking_hours` | 12h | Maximum booking duration |
| `require_deposit_before_confirm` | 1 | Deposit required before confirmation |

All settings are editable in **Manager → Settings**.

---

## Project Structure

```
ktv-rush/
├── config/
│   └── config.php              # DB credentials, app constants
├── includes/
│   ├── db.php                  # PDO connection & query helpers
│   ├── functions.php           # Shared helpers (escaping, money, flash, audit)
│   ├── auth.php                # Session, login/logout, RBAC
│   ├── csrf.php                # CSRF token generation & validation
│   ├── header.php              # HTML head + navigation
│   ├── footer.php              # Footer + JS
│   ├── booking_functions.php   # Availability & pricing logic
│   └── billing_functions.php   # Invoice & payment logic
├── public/
│   ├── index.php               # Homepage / room browser
│   ├── availability.php        # Availability checker
│   ├── reserve.php             # Reservation flow
│   ├── login.php / register.php / logout.php
│   ├── my-bookings.php         # Customer booking list
│   ├── booking-view.php        # Booking details + cancellation
│   └── assets/
│       ├── css/style.css       # Retro arcade theme
│       ├── js/app.js           # Frontend enhancements
│       └── images/
├── staff/
│   ├── index.php               # Staff dashboard
│   ├── bookings.php            # Booking management
│   ├── sessions.php            # Session management
│   ├── billing.php             # Invoices & payments
│   └── reports.php             # Staff reports + CSV
├── manager/
│   ├── index.php               # Manager dashboard
│   ├── rooms.php               # Room management
│   ├── users.php               # User management
│   ├── maintenance.php         # Maintenance tracking
│   ├── settings.php            # System settings
│   └── reports.php             # Manager reports + CSV
├── database/
│   └── ktv_rush_original_export.sql
└── docs/
    └── DATABASE_MAP.md
```

---

## Security

- PDO prepared statements everywhere (no SQL injection)
- CSRF tokens on all state-changing forms
- Password hashing via `password_hash()` (bcrypt)
- Session-based authentication with secure cookie flags
- Server-side role-based access control (client / staff / admin)
- Output escaping via `htmlspecialchars()` on all user data
- Transaction wrapping for multi-step operations (booking, billing, payment)
- Customers can only access their own bookings and invoices

---

## Troubleshooting

**"Database connection error"**
- Check credentials in `config/config.php`
- Verify MariaDB is running: `sudo systemctl status mariadb`
- Verify database exists: `mysql -u root -p -e "SHOW DATABASES;"`

**Blank page / 500 error**
- Check PHP error log: `php -S` prints errors to console; for Apache check `/var/log/apache2/error.log`
- Ensure PHP version is 8.1+

**Views not found**
- The SQL export creates views at the end. Re-import if views are missing:
  `mysql -u root -p ktv_rush < database/ktv_rush_original_export.sql`

**Port 8000 already in use**
- Use a different port: `php -S localhost:8080`

---

## Database Schema

See [docs/DATABASE_MAP.md](docs/DATABASE_MAP.md) for the full entity relationship map.
