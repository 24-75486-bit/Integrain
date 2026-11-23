<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'HomeController::index');
$routes->post('api/auth/login', 'AuthController::login');
$routes->post('api/auth/logout', 'AuthController::logout', ['filter' => 'auth']);
$routes->get('api/products', 'ProductController::index');
$routes->post('api/chat/message', 'ChatController::message');
$routes->get('api/chat/resume/download', 'ChatController::downloadResume');
$routes->post('api/applications', 'ApplicantController::submit');

$routes->get('admin', 'AdminController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/modules/(:segment)', 'AdminController::module/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/employees', 'AdminController::employees', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/products', 'AdminController::products', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/dashboard', 'DashboardController::admin', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants', 'ApplicantController::index', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/applicants/(:num)', 'ApplicantController::updateStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/applicants/(:num)/resume', 'ApplicantController::download/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/vacancies', 'ApplicantController::vacancies', ['filter' => ['auth', 'role:admin']]);
$routes->post('api/admin/vacancies', 'ApplicantController::saveVacancy', ['filter' => ['auth', 'role:admin']]);
$routes->patch('api/admin/vacancies/(:num)', 'ApplicantController::saveVacancy/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/payroll', 'PayrollController::report', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/reports/attendance', 'ReportController::attendance', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/chat/(:num)', 'ChatController::history/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('api/admin/settings', 'SettingsController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('staff/portal', 'StaffController::portal', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/dashboard', 'DashboardController::staff', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/attendance', 'AttendanceController::mine', ['filter' => ['auth', 'role:staff']]);
$routes->get('api/staff/payroll', 'PayrollController::mine', ['filter' => ['auth', 'role:staff']]);
