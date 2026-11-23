<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Customer\\HomeController::index');
$routes->post('api/auth/login', 'Auth\\AuthController::login');
$routes->post('api/auth/logout', 'Auth\\AuthController::logout', ['filter' => 'auth']);
$routes->get('api/products', 'Customer\\ProductController::index');
$routes->post('api/chat/message', 'Customer\\ChatController::message');
$routes->get('api/chat/resume/download', 'Customer\\ChatController::downloadResume');
$routes->post('api/applications', 'Admin\\ApplicantController::submit');

$routes->get('admin', 'Admin\\AdminController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/modules/(:segment)', 'Admin\\AdminController::module/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/employees', 'Admin\\AdminController::employees', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/products', 'Admin\\AdminController::products', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/dashboard', 'Shared\\DashboardController::admin', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants', 'Admin\\ApplicantController::index', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/applicants/(:num)', 'Admin\\ApplicantController::updateStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants/(:num)/resume', 'Admin\\ApplicantController::download/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/vacancies', 'Admin\\ApplicantController::vacancies', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/vacancies', 'Admin\\ApplicantController::saveVacancy', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/vacancies/(:num)', 'Admin\\ApplicantController::saveVacancy/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/payroll', 'Shared\\PayrollController::report', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/reports/attendance', 'Admin\\ReportController::attendance', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/chat/(:num)', 'Customer\\ChatController::history/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/settings', 'Admin\\SettingsController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('staff/portal', 'Staff\\StaffController::portal', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/dashboard', 'Shared\\DashboardController::staff', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/attendance', 'Staff\\AttendanceController::mine', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/payroll', 'Shared\\PayrollController::mine', ['filter' => ['auth', 'role:staff']]);
