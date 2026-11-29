[English](README.md) | **ភាសាខ្មែរ**

# ធនាគារ ចេនឡា (`chenla_sys`) — ប្រព័ន្ធគ្រប់គ្រងធនាគារ និងឥណទាន

ប្រព័ន្ធគ្រប់គ្រងធនាគារ និងមីក្រូហិរញ្ញវត្ថុ (Banking & Loan Management System) ដែលអភិវឌ្ឍឡើងដោយប្រើ **Laravel 10** សម្រាប់ **សាកលវិទ្យាល័យ បៀលប្រាយ (Build Bright University - មហាវិទ្យាល័យវិទ្យាសាស្ត្រ និងបច្ចេកវិទ្យា)**។ ប្រព័ន្ធនេះគ្រប់គ្រងលើព័ត៌មានអតិថិជន (KYC), ការស្នើសុំ និងគណនាឥណទាន, ការគ្រប់គ្រងទ្រព្យបញ្ចាំ, ការសងប្រាក់, ប្រាក់បញ្ញើ, តួនាទី និងសិទ្ធិបុគ្គលិក (RBAC) ព្រមទាំងរបាយការណ៍គ្រប់គ្រង តាមរយៈគេហទំព័រ និង REST API ដែលការពារដោយ Laravel Sanctum។

---

## បច្ចេកវិទ្យាដែលប្រើប្រាស់ (Tech Stack)

- **Backend:** PHP `^8.1` (Docker ប្រើ PHP 8.2), Laravel Framework `^10.0`, Laravel Sanctum `^3.2`
- **Frontend:** Blade Templates, Tailwind CSS, Alpine.js, Lucide Icons, Bootstrap Icons, ពុម្ពអក្សរខ្មែរ Kantumruy Pro / Noto Sans Khmer, Vite `^4.0`
- **មូលដ្ឋានទិន្នន័យ (Database):** MySQL (`pdo_mysql`)
- **Containerization:** Docker (`Dockerfile`)

---

## មុខងារសំខាន់ៗ (Key Features)

- **ទំព័រសាធារណៈ (Public Portal):** ទំព័រដើម (`/`) និងទំព័រអត្រាប្តូរប្រាក់ (`/exchange`)។
- **ផ្ទាំងគ្រប់គ្រង និងវិភាគទិន្នន័យ (Dashboards & Analytics):** ទិដ្ឋភាពទូទៅនៃផលប័ត្រឥណទាន (`/dashboard`, `/admin_dashboard`) សម្រាប់តាមដានកម្ចីកំពុងដំណើរការ/រង់ចាំអនុម័ត ប្រាក់ដើមសរុប ប្រាក់ត្រូវបង់នៅសល់ តម្លៃទ្រព្យបញ្ចាំ ការសងប្រាក់ ប្រាក់បញ្ញើ និងអត្រាកំណើនប្រចាំខែ។
- **ការគ្រប់គ្រងអតិថិជន និង KYC:** មុខងារ CRUD ពេញលេញសម្រាប់អតិថិជន (`/customers`), បញ្ជីអតិថិជនចាស់ (`/customers/old`), ប្រវត្តិហិរញ្ញវត្ថុ (`/customers/history`), និងទិន្នន័យអត្តសញ្ញាណខ្មែរ (`id_number`, ថ្ងៃខែឆ្នាំកំណើត, ទីកន្លែងកំណើត, រូបភាពអត្តសញ្ញាណប័ណ្ណ និងសៀវភៅគ្រួសារ, អាសយដ្ឋាន, ភេទ និងមុខរបរ)។
- **ការគ្រប់គ្រងឥណទាន (Loan Management):** ការបង្កើត និងតាមដានកម្ចី (`/loans`) ដោយមានលេខកូដកម្ចីស្វ័យប្រវត្តិ (`LN-YYYY-XXX`), ការគណនាការប្រាក់ និងប្រាក់សងសរុបនៅ Backend និងការតាមដានស្ថានភាព (`active`, `pending`, `paid`)។
- **ទ្រព្យបញ្ចាំ ការសងប្រាក់ និងប្រាក់បញ្ញើ:** ការវាយតម្លៃទ្រព្យបញ្ចាំ (`/collaterals`), កំណត់ត្រាការបង់សង (`/repayments`), ការគ្រប់គ្រងប្រាក់បញ្ញើ (`/deposits`) និងប្រវត្តិប្រតិបត្តិការ (`/transactions`)។
- **ការកំណត់សិទ្ធិ និងតួនាទី (RBAC):** ការការពារផ្លូវចូលប្រើប្រាស់តាមរយៈ Laravel Gates (`view-roles`, `view-borrowers`, `manage-loans`, `view-reports`, `view-audit-logs`) ជាមួយការគ្រប់គ្រងបុគ្គលិក (`/staff`) និងតួនាទី (`/roles`)។
- **REST API:** Endpoints ក្នុង `routes/api.php` ដែលផ្ទៀងផ្ទាត់សុវត្ថិភាពដោយ `auth:sanctum`។

---

## រចនាសម្ព័ន្ធគម្រោង (Project Structure)

```text
app/
├── Http/Controllers/   # Controllers សម្រាប់ Web & API (Loans, Customers, Collateral, Repayments, Deposits, Staff, Roles, Dashboard)
├── Models/             # Eloquent Models (User, Customer, Loan, Collateral, Repayment, Deposit, Staff, Role, Permission)
└── Providers/          # ការកំណត់សិទ្ធិ Gates ក្នុង AppServiceProvider
database/
├── migrations/         # Migrations សម្រាប់តារាងធនាគារ, KYC, RBAC និងព័ត៌មានអ្នកប្រើប្រាស់
└── seeders/            # DatabaseSeeder (គណនីគំរូ) & PermissionSeeder
docs/
├── diagrams/           # រូបភាពគំនូសតាង DFD Level 0, Level 1 និង Level 2 (PNG)
├── dfd_source.html     # ឯកសារលម្អិត DFD (HTML)
└── DFD_Full_Specification_BBU_Banking_System.docx
routes/
├── web.php             # ផ្លូវចូលប្រើប្រាស់គេហទំព័រ (Web Routes)
└── api.php             # ផ្លូវចូលប្រើប្រាស់ API (Sanctum)
```

---

## ការដំឡើងនៅលើម៉ាស៊ីនផ្ទាល់ (Local Setup)

### តម្រូវការជាមុន (Prerequisites)

- PHP `>= 8.1` (រួមមាន extensions: `pdo_mysql`, `mbstring`, `gd`, `zip`, `bcmath`, `xml`)
- Composer
- Node.js និង npm
- MySQL

### ជំហានដំឡើង

1. **ទាញយកកូដគម្រោង (Clone repository)**
   ```bash
   git clone https://github.com/leap18555/chenla_sys.git
   cd chenla_sys
   ```

2. **ដំឡើងកញ្ចប់កម្មវិធី Backend និង Frontend**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **កំណត់អថេរបរិស្ថាន (.env)**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   កែសម្រួលការភ្ជាប់មូលដ្ឋានទិន្នន័យក្នុងឯកសារ `.env`៖
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=your_database_name
   DB_USERNAME=root
   DB_PASSWORD=your_password
   ```

4. **ដំណើរការ Migrations និង Seeders**
   ```bash
   php artisan migrate --seed
   php artisan db:seed --class=PermissionSeeder
   php artisan storage:link
   ```

5. **ចាប់ផ្តើមម៉ាស៊ីនមេអភិវឌ្ឍន៍ (Development Server)**
   ```bash
   php artisan serve
   ```
   បើកកម្មវិធីរុករកតាមអ៊ីនធឺណិត ហើយចូលទៅកាន់ `http://localhost:8000`។

---

## គណនីគំរូដែលបានបញ្ចូលស្រាប់ (Default Seeded Accounts)

`DatabaseSeeder` បង្កើតគណនីគំរូចំនួន ៣ (ពាក្យសម្ងាត់សម្រាប់គណនីទាំងអស់គឺ៖ `leap18`)៖

| តួនាទី | ឈ្មោះ | អ៊ីមែល | ពាក្យសម្ងាត់ | Role ID |
| :--- | :--- | :--- | :--- | :--- |
| Admin | System Admin | `admin@example.com` | `leap18` | `1` |
| Manager | Branch Manager | `manager@example.com` | `leap18` | `2` |
| Staff | Front Desk Staff | `staff@example.com` | `leap18` | `3` |

> **ចំណាំ៖** សូមផ្លាស់ប្តូរពាក្យសម្ងាត់លំនាំដើមមុនពេលដាក់ឱ្យប្រើប្រាស់ជាផ្លូវការ (Production)។

---

## ការដាក់ឱ្យដំណើរការតាម Docker (Docker Deployment)

គម្រោងនេះមានឯកសារ `Dockerfile` សម្រាប់ដាក់ឱ្យដំណើរការក្នុង Container (កំណត់ port `8080` និងគាំទ្រអថេរ `PORT` សម្រាប់ Railway)៖

```bash
docker build -t chenla-bank .
docker run -p 8080:8080 -e PORT=8080 --env-file .env chenla-bank
```

---

## ឯកសារបច្ចេកទេសប្រព័ន្ធ (System Documentation)

គំនូសតាងលំហូរទិន្នន័យ (DFD) និងឯកសារលម្អិតមាននៅក្នុងថត `docs/`៖

- [ឯកសារលម្អិត DFD (HTML)](docs/dfd_source.html)
- [គំនូសតាងបរិបទកម្រិត ០ (DFD Level 0 — Context Diagram)](docs/diagrams/dfd_level_0_context_diagram.png)
- [គំនូសតាងប្រព័ន្ធកម្រិត ១ (DFD Level 1 — System Overview)](docs/diagrams/dfd_level_1_system.png)
- [គំនូសតាងដំណើរការឥណទានកម្រិត ២ (DFD Level 2 — Loan Process)](docs/diagrams/dfd_level_2_loan_process.png)

---

## អាជ្ញាប័ណ្ណ (License)

គម្រោងនេះត្រូវបានចេញផ្សាយក្រោមអាជ្ញាប័ណ្ណ [MIT license](https://opensource.org/licenses/MIT)។
