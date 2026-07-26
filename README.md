# Student Fees Management System — PHP + MySQL

A registrar-style fee ledger backed by a real MySQL database, with a PHP REST API
and a single-page frontend.

## Folder structure

```
student-fees-system/
├── sql/
│   └── schema.sql        ← run this to create the database and tables
├── config.php             ← database connection settings
├── api/
│   ├── students.php       ← GET (list/single) and POST (create) students
│   └── payments.php       ← POST (record) an installment
├── index.html              ← the frontend (ledger UI)
└── README.md
```

## 1. Set up the database

Using the MySQL command line (or phpMyAdmin / another client), run:

```bash
mysql -u root -p < sql/schema.sql
```

This creates the `student_fees_db` database with two tables:

- **students** — `id`, `name`, `department`, `total_fees`
- **installments** — `id`, `student_id` (FK), `amount`, `payment_date`, `installment_number`

There's also a `student_fee_summary` view if you want to query totals directly
from SQL (fees paid, pending fees, status) without joining manually.

## 2. Configure the connection

Open `config.php` and update the credentials to match your MySQL setup:

```php
$DB_HOST = 'localhost';
$DB_NAME = 'student_fees_db';
$DB_USER = 'root';
$DB_PASS = '';
```

## 3. Run it

Any PHP server works. The simplest option — from inside the `student-fees-system`
folder:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000/index.html` in your browser.

If you're using XAMPP/WAMP/MAMP instead, copy this whole folder into your
`htdocs` (or `www`) directory and visit `http://localhost/student-fees-system/index.html`.

## How the pieces connect

- `index.html` calls `api/students.php` (GET) on load to populate the ledger table.
- Adding a student sends a POST to `api/students.php` with `id`, `name`,
  `department`, `total_fees`.
- Recording a payment sends a POST to `api/payments.php` with `student_id`,
  `amount`, `date`. The server figures out the next installment number itself
  and rejects any payment that would exceed the student's remaining balance.
- After every write, the frontend reloads the full list from the database, so
  what you see always reflects what's actually stored in MySQL.

## Notes

- All queries use PDO prepared statements, so student-supplied values can't be
  used to run arbitrary SQL.
- There's no authentication layer here — if this needs to be exposed beyond a
  local machine, add a login step before wiring it to the internet.
- `installment_number` has a unique constraint per student, so the database
  itself guarantees you can't end up with two "Installment 1" rows for the
  same student even under concurrent requests.
