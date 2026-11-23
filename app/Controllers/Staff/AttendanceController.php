<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\Employee\AttendanceModel;

class AttendanceController extends BaseController
{
    public function mine()
    {
        $employeeId = (int) session()->get('employee_id');
        return $this->response->setJSON((new AttendanceModel())->where('employee_id', $employeeId)->orderBy('attendance_date', 'DESC')->findAll());
    }
}
