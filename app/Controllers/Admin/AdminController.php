<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Employee\EmployeeModel;
use App\Models\Product\ProductModel;

class AdminController extends BaseController
{
    public function index() { return view('home', ['initialRole' => 'admin', 'initialModule' => 'dashboard']); }

    public function module(string $module)
    {
        $allowed = ['dashboard', 'employees', 'inactive-staffs', 'attendance', 'products', 'applicants', 'vacancies', 'salary', 'reports'];
        if (! in_array($module, $allowed, true)) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        if (! $this->request->isAJAX()) return view('home', ['initialRole' => 'admin', 'initialModule' => $module]);
        $viewNames = ['salary' => 'payroll'];
        $viewName = $viewNames[$module] ?? $module;

        return view('admin/' . $viewName . '/index');
    }

    public function employees()
    {
        return $this->response->setJSON((new EmployeeModel())->activeProfiles());
    }

    public function products()
    {
        return $this->response->setJSON((new ProductModel())->catalogue());
    }
}
