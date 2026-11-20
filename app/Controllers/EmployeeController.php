<?php

namespace App\Controllers;

use App\Models\EmployeeModel;

class EmployeeController extends BaseController
{
    public function index() { return $this->response->setJSON((new EmployeeModel())->activeProfiles()); }

    public function show(int $id)
    {
        $employee = (new EmployeeModel())->find($id);
        return $employee ? $this->response->setJSON($employee) : $this->response->setStatusCode(404)->setJSON(['message' => 'Employee not found.']);
    }
}
