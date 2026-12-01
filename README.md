# KHATA BOOK - Credit(Udhaar) Management System.

A simple web app to manage **udhaar (credit)** records of a small shop. Add customers, record credit and payments, and see who owes how much.

## Features

- Secure shopkeeper login and registration
- Customer management (add, edit, delete, search)
- Credit and payment entry with validation
- Customer ledger with running balance
- Dashboard with totals and top dues
- Reports with filters and CSV export

## Screenshots

| Dashboard | Customers |
|---|---|
| ![Dashboard](docs/screenshots/03-dashboard.jpg) | ![Customers](docs/screenshots/04-customers.jpg) |

| Ledger | Reports |
|---|---|
| ![Ledger](docs/screenshots/07-customer-ledger.jpg) | ![Reports](docs/screenshots/10-reports.jpg) |

## Tech Stack

PHP, MySQL, JavaScript, HTML, CSS (runs on XAMPP)

## Run Locally

1. Put the project folder in `C:\xampp\htdocs\KhataBook` and start **Apache** and **MySQL**.
2. In phpMyAdmin, create a database `udhaar_manager` and import `database/udhaar_manager.sql`.
3. Open `http://localhost/KhataBook/index.php`, register an account and log in.

## Author

Jay Bhavsar
