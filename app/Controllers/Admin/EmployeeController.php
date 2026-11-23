<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Employee\EmployeeModel;

class EmployeeController extends BaseController
{
    public function index() { return $this->response->setJSON((new EmployeeModel())->activeProfiles()); }

    public function show(int $id)
    {
        $employee = (new EmployeeModel())->find($id);
        return $employee ? $this->response->setJSON($employee) : $this->response->setStatusCode(404)->setJSON(['message' => 'Employee not found.']);
    }
}
