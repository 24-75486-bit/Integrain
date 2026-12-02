<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Customer\\HomeController::index');
$routes->get('login', 'Customer\\HomeController::login');
$routes->post('api/auth/login', 'Auth\\AuthController::login');
$routes->post('api/auth/forgot-password', 'Auth\\AuthController::requestPasswordReset');
$routes->post('api/auth/reset-password', 'Auth\\AuthController::resetPassword');
$routes->post('api/auth/logout', 'Auth\\AuthController::logout', ['filter' => 'auth']);
$routes->get('api/products', 'Customer\\ProductController::index');
$routes->get('api/products/(:num)/image', 'Customer\\ProductController::image/$1');
$routes->post('api/chat/message', 'Customer\\ChatController::message');
$routes->get('api/chat/resume/download', 'Customer\\ChatController::downloadResume');
$routes->post('api/applications', 'Admin\\ApplicantController::submit');
$routes->post('api/applications/form', 'Admin\\ApplicantController::submitForm');

$routes->get('admin', 'Admin\\AdminController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/modules/(:segment)', 'Admin\\AdminController::module/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/employees', 'Admin\\EmployeeController::index', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/employees', 'Admin\\EmployeeController::create', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/employees/(:num)', 'Admin\\EmployeeController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->delete('api/admin/employees/(:num)', 'Admin\\EmployeeController::remove/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/employees/(:num)/photo', 'Admin\\EmployeeController::photo/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/notifications/(:num)/resend', 'Admin\\ApplicantController::resendNotification/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/inactive-staffs', 'Admin\\EmployeeController::inactive', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/inactive-staffs/(:num)/reactivate', 'Admin\\EmployeeController::reactivate/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/attendance', 'Admin\\AttendanceController::index', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/attendance', 'Admin\\AttendanceController::save', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/products', 'Admin\\ProductController::index', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/products', 'Admin\\ProductController::create', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/products/(:num)', 'Admin\\ProductController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/payroll/summary', 'Shared\\PayrollController::summary', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/payroll/process', 'Shared\\PayrollController::process', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/pay-requests', 'Shared\\PayrollController::requests', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/pay-requests/(:num)', 'Shared\\PayrollController::reviewRequest/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/dashboard', 'Shared\\DashboardController::admin', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants', 'Admin\\ApplicantController::index', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/applicants/(:num)', 'Admin\\ApplicantController::updateStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants/(:num)/resume', 'Admin\\ApplicantController::viewResume/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/vacancies', 'Admin\\ApplicantController::vacancies', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/vacancies', 'Admin\\ApplicantController::saveVacancy', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/vacancies/(:num)', 'Admin\\ApplicantController::saveVacancy/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/payroll', 'Shared\\PayrollController::report', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/reports/attendance', 'Admin\\ReportController::attendance', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/reports/summary', 'Admin\\ReportController::summary', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/chat/(:num)', 'Customer\\ChatController::history/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/settings', 'Admin\\SettingsController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('staff/portal', 'Staff\\StaffController::portal', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/dashboard', 'Shared\\DashboardController::staff', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/profile', 'Staff\\StaffController::profile', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/attendance', 'Staff\\AttendanceController::mine', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/payroll', 'Shared\\PayrollController::mine', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/payslips', 'Shared\\PayrollController::myPayslips', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/pay-requests', 'Shared\\PayrollController::myRequests', ['filter' => ['auth', 'role:staff']]);
$routes->post('api/staff/pay-requests', 'Shared\\PayrollController::submitRequest', ['filter' => ['auth', 'role:staff']]);
