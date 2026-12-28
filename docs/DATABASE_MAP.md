# KTV RUSH — Database Map

Source: `database/ktv_rush_original_export.sql` (MariaDB 10.11)

23 tables, 7 views. Schema is preserved as-is — the application reads and writes within it.

---

## Core Entities

### `users` / `roles`
Authentication and authorization.

| Column | Type | Notes |
|--------|------|-------|
| `id` | int AI | PK |
| `email` | varchar(190) | Unique login |
| `password_hash` | varchar(255) | bcrypt |
| `full_name` | varchar(120) | |
| `phone` | varchar(30) | |
| `role_id` | int FK | → `roles.id` |
| `is_active` | tinyint | |
| `last_login_at` | datetime | |

**Roles:** `client` (1), `staff` (2), `admin` (3)

### `customer_profiles`
Customer contact info. Linked to `users` via `user_id` (nullable — walk-in customers have no account).

| Column | Notes |
|--------|-------|
| `id` | PK — referenced by `bookings.customer_id` |
| `user_id` | FK → `users.id`, unique, nullable |
| `full_name`, `email`, `phone`, `address`, `notes` | |

### `staff_profiles`
Employee details for staff/admin users.

| Column | Notes |
|--------|-------|
| `user_id` | FK → `users.id`, unique |
| `employee_no` | Unique, e.g. EMP-0001 |
| `position`, `shift`, `hired_at`, `notes` | |

---

### `rooms` / `room_categories` / `amenities` / `room_amenities`
Room inventory.

**`room_categories`** — pricing and capacity per category:

| Column | Notes |
|--------|-------|
| `code` | STD, DLX, VIP, PARTY |
| `capacity` | Max guests |
| `hourly_rate` | Base rate |
| `extension_rate` | Rate per 30-min extension |
| `min_hours` | Minimum booking duration |

**`rooms`**:

| Column | Notes |
|--------|-------|
| `code` | Unique, e.g. STD-1 |
| `category_id` | FK → `room_categories.id` |
| `floor` | e.g. 2F, 3F |
| `status` | `available`, `occupied`, `cleaning`, `maintenance` |
| `is_active` | Listed for public booking |

**`amenities`** + **`room_amenities`**: many-to-many room features (4K TV, Wi-Fi, etc.)

---

### `bookings`
The central entity. Every reservation flows through here.

| Column | Notes |
|--------|-------|
| `reference` | Unique, e.g. KTV-1001 |
| `customer_id` | FK → `customer_profiles.id` |
| `room_id` | FK → `rooms.id` |
| `category_id` | FK → `room_categories.id` |
| `guests` | Guest count |
| `scheduled_start` / `scheduled_end` | DATETIME window |
| `status` | ENUM: `pending`, `confirmed`, `checked_in`, `in_session`, `completed`, `cancelled` |
| `deposit_required` | Computed deposit amount |
| `room_charge_estimate` | Estimated charge |
| `created_by` / `confirmed_by` | FK → `users.id` |
| `confirmed_at`, `checked_in_at`, `completed_at`, `cancelled_at` | Timestamp tracking |
| `cancel_reason` | Cancellation note |

**Status flow:**
```
pending → confirmed → checked_in → in_session → completed
   │           │                                              │
   └───────────┴──────────────── cancelled ◄───────────────────┘
```

### `booking_history`
Append-only audit trail of status changes per booking.

### `booking_payments`
Deposits and refunds (pre-invoice payments).

| Column | Notes |
|--------|-------|
| `amount` | Positive for deposit, positive for refund (type distinguishes) |
| `method` | `cash`, `gcash`, `card`, `bank` |
| `type` | `deposit`, `refund`, `settlement` |
| `reference` | e.g. DEP-KTV-1001, REF-KTV-1001 |

---

### `room_sessions`
Active/ended room usage sessions. Created at check-in/start, closed at check-out.

| Column | Notes |
|--------|-------|
| `booking_id` | FK → `bookings.id` |
| `room_id` | FK → `rooms.id` |
| `started_at` / `scheduled_end_at` / `ended_at` | Actual vs scheduled times |
| `status` | `active`, `ended` |

### `session_extensions`
Approved time extensions on active sessions.

| Column | Notes |
|--------|-------|
| `session_id` | FK → `room_sessions.id` |
| `minutes` | Extension duration |
| `amount` | Charge |
| `approved_by` | FK → `users.id` |

### `session_rates`
Predefined extension packages per category (30 min / 60 min pricing).

---

### `invoices` / `invoice_items`
Billing. One invoice per booking (latest non-void).

**`invoices`**:

| Column | Notes |
|--------|-------|
| `invoice_no` | Unique, e.g. INV-2001 |
| `booking_id` | FK → `bookings.id` |
| `room_charge`, `extension_charge`, `overtime_charge`, `fee_charge` | Line item totals |
| `discount`, `tax` | Adjustments |
| `total` | Grand total |
| `deposit_applied` | Deposits credited |
| `balance_due` | Remaining amount |
| `status` | `unpaid`, `partial`, `paid`, `void` |

**`invoice_items`**: itemized lines (room, extension, overtime, fee, discount, tax).

### `payments`
Actual money collected against invoices. Creates official receipts.

| Column | Notes |
|--------|-------|
| `receipt_no` | Unique, e.g. OR-3001 |
| `booking_id` / `invoice_id` | FKs |
| `amount`, `tendered`, `change_due` | Cash handling |
| `method` | `cash`, `gcash`, `card`, `bank` |
| `is_void` / `void_reason` | Void tracking |
| `received_by` | FK → `users.id` |

---

### `room_maintenance`
Maintenance tickets. Open issues block room booking.

| Column | Notes |
|--------|-------|
| `room_id` | FK → `rooms.id` |
| `reason` | Description |
| `status` | `open`, `resolved` |
| `reported_by` / `resolved_by` | FK → `users.id` |
| `started_at` / `resolved_at` | |

---

### `operating_hours`
Business hours per day of week (0=Sunday..6=Saturday). Handles overnight closing.

### `system_settings`
Key-value business configuration. All editable via Manager → Settings.

Key settings: `deposit_percent`, `tax_percent`, `cancellation_window_hours`,
`cancellation_fee_percent`, `grace_minutes`, `overtime_increment_minutes`,
`min_advance_minutes`, `max_booking_hours`, `require_deposit_before_confirm`.

### `audit_logs`
System-wide audit trail of user actions.

### `game_scores`
Arcade game high scores (retro theme tie-in). Not used by booking workflow.

### `booking_statuses`
Label/tone mapping for booking statuses (used for badge display).

---

## Views (Reporting)

| View | Purpose |
|------|---------|
| `vw_booking_report` | Per-booking financial + status summary |
| `vw_booking_status_summary` | Aggregated counts and values by status |
| `vw_customer_booking_history` | Per-customer booking stats and spend |
| `vw_payment_report` | Unified payments + deposits/refund ledger |
| `vw_revenue_report` | Daily revenue: invoiced, collected, deposits, outstanding |
| `vw_room_utilization` | Per-room session count, hours, revenue |
| `vw_staff_operations` | Per-staff activity and collection metrics |

All manager/staff reports query these views directly.

---

## Key Relationships

```
users (role_id → roles)
  ├── customer_profiles (user_id)
  │     └── bookings (customer_id)
  │           ├── rooms (room_id) → room_categories (category_id)
  │           ├── booking_history
  │           ├── booking_payments
  │           ├── room_sessions → session_extensions
  │           ├── invoices → invoice_items
  │           └── payments
  ├── staff_profiles (user_id)
  └── audit_logs (user_id)

rooms → room_amenities → amenities
rooms → room_maintenance
room_categories → session_rates
```
