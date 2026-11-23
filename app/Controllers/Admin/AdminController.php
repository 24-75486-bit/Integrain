<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Employee\EmployeeModel;
use App\Models\Product\ProductModel;

class AdminController extends BaseController
{
    public function index() { return redirect()->to('/'); }

    public function module(string $module)
    {
        $allowed = ['dashboard', 'employees', 'attendance', 'products', 'applicants', 'vacancies', 'salary', 'reports'];
        if (! in_array($module, $allowed, true)) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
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
