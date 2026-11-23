<?php

namespace App\Controllers;

use App\Models\EmployeeModel;
use App\Models\ProductModel;

class AdminController extends BaseController
{
    public function index() { return redirect()->to('/'); }

    public function module(string $module)
    {
        $allowed = ['dashboard', 'employees', 'attendance', 'products', 'applicants', 'vacancies', 'salary', 'reports'];
        if (! in_array($module, $allowed, true)) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return view('admin/' . $module);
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
