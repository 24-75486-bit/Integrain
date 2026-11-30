# Integrain Project Guide

This guide describes the current code in this repository. The CI4 project remains the main application and MySQL remains the source of truth. The Python service is separate and does not connect directly to the application database.

## Project structure

```text
Integrain-git/
├── app/
│   ├── Config/                 Routes, database, filters, security, and framework settings
│   ├── Controllers/
│   │   ├── Auth/               Login and logout
│   │   ├── Admin/              Admin pages, applicants, employees, reports, settings
│   │   ├── Customer/           Storefront, products, and assistant endpoints
│   │   ├── Shared/             Dashboard and payroll endpoints used across roles
│   │   ├── Staff/              Staff portal and personal attendance
│   │   └── BaseController.php
│   ├── Database/Migrations/    Versioned database migrations
│   ├── Filters/                Authentication and role authorization
│   ├── Libraries/              CI4-to-Python assistant client
│   ├── Models/
│   │   ├── Applicant/          ApplicantModel
│   │   ├── Employee/           EmployeeModel and AttendanceModel
│   │   ├── Payroll/            PayRequestModel and PayrollTransactionModel
│   │   ├── Product/            ProductModel
│   │   ├── Store/              StoreSettingModel
│   │   └── User/               UserModel
│   └── Views/
│       ├── layouts/            Shared HTML document and asset shell
│       ├── components/         Navigation, footer, icon library, toast, account settings
│       ├── auth/               Login and login error modal
│       ├── admin/              Admin shell and module views
│       ├── chat/               Customer assistant and resume submission UI
│       ├── customer/           Storefront and product pages
│       └── staff/              Staff dashboard portal
├── public/assets/
│   ├── css/                    Shared, admin, and staff styles
│   ├── js/admin/               Admin module interactions
│   ├── js/customer/            Storefront products and assistant interactions
│   ├── js/shared/              Shared navigation, login, and settings behavior
│   └── js/staff/               Staff portal interactions and loader
├── python_ai/                  FastAPI assistant and DOCX generation service
├── writable/                   CI4 logs, cache, sessions, and private application files
├── tests/                      CI4 tests
├── integrain_db.sql            Database dump
├── patch_existing_db.sql       Patch for applicable pre-existing databases
└── spark                       CI4 command line
```

`app/Views/home.php` remains the storefront view entry point used by the controller. It renders `layouts/main.php`, which assembles the page from smaller views. Existing element IDs, classes, and `data-*` selectors are retained so the current JavaScript continues to find its elements.

## Where to make changes

- **Routes and app configuration:** `app/Config/Routes.php`, `app/Config/Filters.php`, and other files under `app/Config/`.
- **Authentication and role checks:** `app/Controllers/Auth/`, `app/Filters/`, and `app/Models/User/`.
- **Admin features:** `app/Controllers/Admin/`, `app/Controllers/Shared/PayrollController.php`, `app/Views/admin/`, and `public/assets/js/admin/`. Employee, attendance, product, applicant, vacancy, payroll, dashboard, and report operations read and write through CI4 to MySQL.
- **Staff features:** `app/Controllers/Staff/`, `app/Views/staff/`, and `public/assets/js/staff/`.
- **Public storefront and customer assistant:** `app/Controllers/Customer/`, `app/Views/customer/`, `app/Views/chat/`, and `public/assets/js/customer/`.
- **Database access:** `app/Models/` and controller endpoints. Do not put database queries in views.
- **Python assistant:** `python_ai/app/`; setup is documented in `python_ai/README.md`.
- **Database schema changes:** `app/Database/Migrations/`. Apply pending migrations with `php spark migrate`; the employee profile fields and password reset OTP storage are versioned here.

## Setup

### Requirements

Use PHP 8.2 or newer with the extensions required by the project and MySQLi enabled, MySQL/MariaDB, and Python 3.10 or newer for the assistant. The CI4 Python client also needs PHP cURL support.

### Configure the database and CI4

1. Start MySQL in XAMPP.
2. Import `integrain_db.sql` only when creating a new local database. For an existing database, first back it up and check whether `patch_existing_db.sql` is the correct patch for its current version. Do not drop or recreate a database that contains application data.
3. Configure the root `.env` with the correct `app.baseURL`, database name, host, username, and password.
4. From the project root, run `php spark migrate` when a pending migration is required, then `php spark serve`.
5. Open the local address printed by the server.

Keep `.env` local. Do not commit database credentials or API keys.

### Configure the Python assistant

From the `python_ai` folder:

```powershell
py -m venv .venv
.\.venv\Scripts\Activate.ps1
pip install -r requirements.txt
Copy-Item .env.example .env
```

Set the same long random `AI_SERVICE_API_KEY` in `python_ai/.env` and the root CI4 `.env`. Set `OPENAI_API_KEY` in the Python `.env` to enable natural language answers. Start the Python API in that folder:

```powershell
uvicorn app.main:app --host 127.0.0.1 --port 8001
```

Run `php spark serve` in a second terminal from the project root. Keep the Python service on loopback; CI4 sends it only the public product, vacancy, and store information needed for customer replies. Without an OpenAI key, the service uses its limited rule-based fallback.

## Existing behavior to preserve

- CI4 owns sessions, authentication, authorization, database reads and writes, uploads, and admin operations.
- The assistant gets a limited public-information context from CI4. It does not get unrestricted database access.
- Generated resumes are editable DOCX files. Generating one does not submit an application.
- Application uploads are stored in `writable/` and served to authorized administrators through CI4.
- Admin module content is fetched from `/admin/modules/{name}`. Staff portal markup is fetched from `/staff/portal`.
- Admin and staff API routes retain their authentication and role filters.
- No public route URLs or methods, database tables, records, procedures, functions, database views, or triggers were removed or changed as part of the organization. Route handlers were updated to point to the controllers' new namespaces.

## Tests and verification

Run the CI4 test suite with `vendor/bin/phpunit` when Composer dependencies are installed. Python service tests are in `python_ai/tests/` and can be run from `python_ai` with `python -m unittest discover -s tests`.

After moving application files, verify PHP syntax, the route list (`php spark routes`), frontend JavaScript syntax, and the affected pages and AJAX requests in a running local environment. A syntax check alone does not prove that MySQL, OpenAI, or browser interactions are available.

## Notes from the inspection

`app/Controllers/Home.php` and `app/Views/welcome_message.php` are the unused CodeIgniter welcome-page pair; the `/` route uses `Customer/HomeController`. The explicit admin employee list is served by `Admin/EmployeeController`; `Admin/AdminController` remains the admin page/module controller and retains its legacy read method.
