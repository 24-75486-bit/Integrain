# Integrain Agent Guide

This file is the project map for future coding agents. Read this first, then open only the referenced files for the area being changed. The running MySQL database is the operational source of truth; `integrain_db.sql` is the checked-in base schema and seed snapshot. As inspected on 2026-12-01, the four approved additive migrations were applied in batch 1. Verify `php spark migrate:status` before database work. The SQL dump remains a base snapshot; import it and run migrations for a current schema. Further schema changes still require explicit approval.

## Project overview

Integrain is an internal employee and payroll portal for a rice retailer, with a public product storefront, customer chat and assisted job application flow. The PHP application uses CodeIgniter 4.7, MySQL/MariaDB, server-rendered PHP views, JavaScript `fetch`/AJAX, Bootstrap 5 and Bootstrap Icons from CDN, plus jQuery for existing frontend integrations. `python_ai/` is a separate Python assistant service; PHP remains the web runtime. Do not add Node.js or Express as runtime dependencies.

## Architecture and useful entry points

- `app/Config/Routes.php` defines the public pages, JSON endpoints, HTTP verbs, and route filters. Protected admin endpoints use `auth` and `role:admin`; staff endpoints use `auth` and `role:staff`.
- `app/Filters/AuthFilter.php` requires a logged-in session and sends browser requests to `/login` when the session expires. API requests receive JSON errors.
- `app/Filters/RoleFilter.php` enforces the role kept in the server session. Never use a role or account ID supplied by browser data.
- Controllers are grouped by domain in `app/Controllers/{Admin,Auth,Customer,Shared,Staff}`. Models live in `app/Models/{Applicant,Employee,Payroll,Product,Store,User}`.
- `app/Views/layouts/main.php` composes the single-page shell and loads shared CSS and JavaScript. `app/Views/admin/shell.php` contains the admin navigation and module mount point. Admin pages under `app/Views/admin/*/index.php` are fetched as fragments by `public/assets/js/admin/controller.js`.
- `public/assets/js/shared/appController.js` handles page/login/session navigation, account controls, and shared UI. `public/assets/js/admin/controller.js` loads admin modules and wires their forms/tables. `public/assets/js/staff/loadView.js` fetches the protected staff portal; `public/assets/js/staff/controller.js` populates it.
- The UI uses classes in `public/assets/css/styles.css`, `admin.css`, and `staff.css`. Preserve the green visual theme and existing responsive panel/table patterns.
- `app/Config/App.php` sets the application timezone to `Asia/Manila`. Admin and staff panel date headings use the server clock in that timezone.

## Database map and live migration status

The configured database is `integrain_db`. The base schema includes core tables for users, employees, attendance, applicants, job openings, products, payroll, chat, audit/login logs, settings, and holidays, plus views/procedures/triggers from `integrain_db.sql`. The SQL dump is a base snapshot; apply migrations after importing it to reproduce the current schema.

The four approved migrations were applied on 2026-12-01 (batch 1):

- `AddAssistantApplicationSupport`: adds job opening responsibilities, qualifications, requirements, and employment type; extends applicant status values; creates `chat_resume_drafts`.
- `CreatePasswordResetOtps`: creates OTP reset storage keyed to `users.user_id`.
- `AddEmployeeProfileFields`: adds `position_title`, `birth_date`, and `photo_path` to `employees`.
- `AddEmployeeExitAndNotificationTracking`: adds nullable `resigned_date` and creates `email_notifications` for retryable delivery state.

A pre-migration live database backup is stored at `writable/backups/integrain-before-approved-migrations-20261201.sql`. It contains sensitive account data; keep it private and do not commit or serve it publicly. Employee/user/applicant row counts were 3/4/1 before and after migration.

The live `employees` table now includes employee identity/name/contact/email/address, position, birth date, photo path, hire date, daily rate, employment status, resignation date, and timestamps. `users.user_id` is the login identity and `users.employee_id` references `employees.employee_id`; roles are `Admin` or `Staff`, with hashed passwords. `applicants` references `job_openings`; statuses include the current workflow values while preserving legacy allowed values. `job_openings` stores the vacancy description, detail fields, slots, open state, and creator. `email_notifications` stores recipient, notification type/entity, idempotency key, attempts/status, and an encrypted retry payload. `chat_resume_drafts` stores assistant resume workflow drafts; `password_reset_otps` stores hashed reset tokens and rate-limit state.

Payroll tables include `payroll_transactions`, `pay_requests`, `pay_adjustments`, `advance_deductions`, `payroll_settings`, and `holidays`. Existing views include `v_payroll_detail`, `v_salary_report`, `v_pay_request_detail`, and `v_transaction_history`. The SQL snapshot defines stored procedures such as `sp_compute_salary`, `sp_compute_salary_all`, `sp_compute_salary_core`, `sp_decide_applicant`, `sp_save_attendance`, `sp_save_job_opening`, and pay-request procedures. Preserve procedures, constraints, triggers, views, and historical rows.
## Roles and protected workflows

- **Admin**: employee directory, inactive staff, attendance, products, applicants, vacancies, salary/payroll, and reports. Authorization comes from route filters and the session.
- **Staff**: personal dashboard, profile, attendance, payslips/payroll, and pay requests. Staff APIs derive the employee ID from the session-linked user, not a submitted employee ID.
- **Customer/applicant**: public product browsing, existing chat, and application submission. The existing bot is out of scope and must not be modified. Resume upload submission is validated and stored privately; admin access to a resume is through the filtered `/api/admin/applicants/{id}/resume` route.

Employee creation keeps the original fields and adds required Email Address validation; the picture stays optional. It serializes email and username allocation, commits the employee and linked staff user together, then queues an encrypted invitation. Failed invitation delivery does not roll back the account and can be retried from the employee directory. The preserved form does not collect a daily rate, so creation keeps the prior default of zero; payroll cannot process that employee until a valid rate is set through an authorized workflow. Employee removal changes employment status and disables the linked account instead of deleting history.

Applicant code opens private resume files through an admin route and updates only `Pending` to `Under Review`. Accept/reject updates persist before email delivery; failed notifications are retryable.

Vacancy create/edit uses `/api/admin/vacancies` and refreshes the module list after a successful AJAX response. Salary requests use the existing payroll routes and stored procedures; do not replace their business calculations with frontend math.

The Reports module summary uses validated `from`/`to` dates and aggregates employees, attendance records, `v_salary_report`, applicants, open vacancies, and available products from MySQL. The attendance detail endpoint reads `v_attendance_history`. Keep displayed report figures database-derived; the initial table row is only a loading state.

## Development and security conventions

- Inspect current tables and migrations before database work. The four listed migrations were explicitly approved and applied. Obtain explicit user approval before any further schema change. Use additive CI4 migrations; do not drop/rename production columns, roll back features destructively, or erase historical rows.
- Use CI4 query builders or bound parameters, server-side validation, transactions for related rows, auth/role filters, and CSRF tokens on state-changing requests.
- Keep applicant uploads in `writable/`, validate file extension and MIME type, and serve only through authenticated admin routes with inline content headers for supported types.
- SMTP settings are read from `.env` as `email.fromEmail`, `email.fromName`, `email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPPort`, and `email.SMTPCrypto`. Never commit SMTP passwords, print `.env`, or log email body/password content. The checked-in `env` file is a template only.
- Never return employee passwords or sensitive configuration in JSON. Temporary passwords are hashed in `users` and stored only as encrypted retry payload until invitation delivery succeeds.
- Frontend API calls should send same-origin credentials and the `X-CSRF-TOKEN` header for mutations. Escape database values before placing them in HTML.
- Use the `integrainUrl()` helper for URLs so the app works in a subdirectory as well as at the host root.
- Admin navigation state is reflected in the URL (`/admin/modules/{module}`); direct admin and staff URLs return the application shell and are protected by filters.
- Prefer event delegation or module-scoped listeners. `loadAdminModule()` replaces the module mount element before mounting a new fragment so listeners from previous modules cannot fire on later visits.

## Main file references

| Area | Main files |
|---|---|
| Routes and access | `app/Config/Routes.php`, `app/Config/Filters.php`, `app/Filters/AuthFilter.php`, `app/Filters/RoleFilter.php` |
| Employee accounts | `app/Controllers/Admin/EmployeeController.php`, `app/Models/Employee/EmployeeModel.php`, `app/Models/User/UserModel.php`, `app/Views/admin/employees/index.php` |
| Inactive staff | `app/Controllers/Admin/EmployeeController.php`, `app/Views/admin/inactive-staffs/index.php`, `app/Views/admin/shell.php` |
| Applicant workflow | `app/Controllers/Admin/ApplicantController.php`, `app/Models/Applicant/ApplicantModel.php`, `app/Views/admin/applicants/index.php` |
| Reports | `app/Controllers/Admin/ReportController.php`, `app/Views/admin/reports/index.php`, `public/assets/js/admin/controller.js` |
| Email delivery | `app/Libraries/NotificationMailer.php`, `app/Config/Email.php`, `app/Database/Migrations/2026-12-01-000001_AddEmployeeExitAndNotificationTracking.php` |
| Vacancies | `app/Controllers/Admin/ApplicantController.php`, `app/Views/admin/vacancies/index.php` |
| Payroll | `app/Controllers/Shared/PayrollController.php`, `app/Models/Payroll/`, `app/Views/admin/payroll/index.php`, `integrain_db.sql` |
| Products | `app/Controllers/Admin/ProductController.php`, `app/Models/Product/ProductModel.php`, `app/Views/admin/products/index.php` |
| Login/session | `app/Controllers/Auth/AuthController.php`, `app/Views/auth/login.php`, `public/assets/js/shared/appController.js` |
| Browser modules | `public/assets/js/admin/controller.js`, `public/assets/js/staff/loadView.js`, `public/assets/js/staff/controller.js` |

## Current limitations and verification notes

- SMTP values are read from local `.env`; never display credentials. A live email should only be considered verified after a controlled test recipient is available; SMTP acceptance is not the same as inbox delivery.
- The temporary password email asks employees to change the password after sign-in. The existing authentication flow supports password reset but does not enforce a first-login password change.
- PDF and image resumes preview in the modal. Existing DOCX files remain supported and are delivered as downloads because the browser has no native DOCX viewer.
- Legacy inactive employee rows without a known departure date show an empty resignation date; no date is inferred from unrelated timestamps.
- Employee/user/applicant row counts were 3/4/1 before and after the approved migrations. No employee was created and no live email was sent during this task. The available `composer test` command currently invokes an obsolete global PHPUnit that fails on PHP 8 because `each()` is unavailable; PHP/JS syntax, migrations, schema, and route listing can still be checked. Do not report mail delivery, browser interaction, or payroll end-to-end behavior as tested without exercising those workflows.
