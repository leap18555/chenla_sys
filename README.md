**English** | [ភាសាខ្មែរ](README.km.md)

# Chhenla Bank (`chenla_sys`) — Banking & Loan Management System

A Khmer-first Banking and Microfinance Loan Management System built with **Laravel 10** for **Build Bright University (Faculty of Science & Technology)**. The platform manages borrower KYC profiles, loan origination and calculations, collateral tracking, repayments, deposits, staff roles/permissions, and executive reporting through both a web interface and a Sanctum-authenticated REST API.

---

## Tech Stack

- **Backend:** PHP `^8.1` (Docker image uses PHP 8.2), Laravel Framework `^10.0`, Laravel Sanctum `^3.2`
- **Frontend:** Blade Templates, Tailwind CSS, Alpine.js, Lucide Icons, Bootstrap Icons, Kantumruy Pro / Noto Sans Khmer fonts, Vite `^4.0`
- **Database:** MySQL (`pdo_mysql`)
- **Containerization:** Docker (`Dockerfile`)

---

## Key Features

- **Public Portal:** Landing page (`/`) and currency exchange page (`/exchange`).
- **Dashboards & Analytics:** Portfolio overview (`/dashboard`, `/admin_dashboard`) tracking active/pending loans, total principal, remaining payable, collateral value, repayments, deposits, and month-over-month growth.
- **Borrower & KYC Management:** Full CRUD for customers (`/customers`), returning borrower credit profiles (`/customers/old`), financial history (`/customers/history`), and Khmer identity fields (`id_number`, date/place of birth, National ID & Family Book photo uploads, address details, gender, and occupation).
- **Loan Management:** Loan creation and tracking (`/loans`) with automatic sequential numbering (`LN-YYYY-XXX`), backend interest/payable calculations, and status tracking (`active`, `pending`, `paid`).
- **Collateral, Repayments & Deposits:** Collateral valuation (`/collaterals`), loan repayment recording (`/repayments`), deposit management (`/deposits`), and transaction history (`/transactions`).
- **Role-Based Access Control (RBAC):** Gate-protected routes (`view-roles`, `view-borrowers`, `manage-loans`, `view-reports`, `view-audit-logs`) with staff (`/staff`) and role (`/roles`) management.
- **REST API:** Token-based API routes defined in `routes/api.php` using `auth:sanctum`.

---

## Project Structure

```text
app/
├── Http/Controllers/   # Web & API controllers (Loans, Customers, Collateral, Repayments, Deposits, Staff, Roles, Dashboard)
├── Models/             # Eloquent models (User, Customer, Loan, Collateral, Repayment, Deposit, Staff, Role, Permission)
└── Providers/          # Gate definitions in AppServiceProvider
database/
├── migrations/         # Schema migrations for core banking, KYC, RBAC, and user profiles
└── seeders/            # DatabaseSeeder (default users) & PermissionSeeder
docs/
├── diagrams/           # DFD Level 0, Level 1, and Level 2 PNG diagrams
├── dfd_source.html     # Full DFD specification source
└── DFD_Full_Specification_BBU_Banking_System.docx
routes/
├── web.php             # Web interface routes
└── api.php             # Sanctum-protected API endpoints
```

---

## Local Setup

### Prerequisites

- PHP `>= 8.1` (with `pdo_mysql`, `mbstring`, `gd`, `zip`, `bcmath`, `xml`)
- Composer
- Node.js & npm
- MySQL

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/leap18555/chenla_sys.git
   cd chenla_sys
   ```

2. **Install backend and frontend dependencies**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Configure environment variables**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update the database settings in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=your_database_name
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

4. **Run migrations and seeders**
   ```bash
   php artisan migrate --seed
   php artisan db:seed --class=PermissionSeeder
   php artisan storage:link
   ```

5. **Start the development server**
   ```bash
   php artisan serve
   ```
   Visit `http://localhost:8000` in your browser.

---

## Default Seeded Accounts

`DatabaseSeeder` creates three demo accounts (password for all: `leap18`):

| Role | Name | Email | Password | Role ID |
| :--- | :--- | :--- | :--- | :--- |
| Admin | System Admin | `admin@example.com` | `` | `1` |
| Manager | Branch Manager | `manager@example.com` | `` | `2` |
| Staff | Front Desk Staff | `staff@example.com` | `` | `3` |

> **Note:** Change default credentials before deploying to production.

---

## Docker Deployment

A `Dockerfile` is included for containerized deployments (configured for port `8080` and Railway-style `PORT` environment injection):

```bash
docker build -t chenla-bank .
docker run -p 8080:8080 -e PORT=8080 --env-file .env chenla-bank
```

---

## System Documentation

Data Flow Diagrams and specifications are available in the `docs/` directory:

- [DFD Full Specification (HTML)](docs/dfd_source.html)
- [DFD Level 0 — Context Diagram](docs/diagrams/dfd_level_0_context_diagram.png)
- [DFD Level 1 — System Overview](docs/diagrams/dfd_level_1_system.png)
- [DFD Level 2 — Loan Process](docs/diagrams/dfd_level_2_loan_process.png)

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
