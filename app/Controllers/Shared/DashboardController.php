<?php

namespace App\Controllers\Shared;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function admin()
    {
        $db = db_connect();
        return $this->response->setJSON([
            'employees' => $db->table('employees')->where('employment_status', 'Active')->countAllResults(),
            'applicants' => $db->table('applicants')->where('application_status', 'Pending')->countAllResults(),
            'attendance' => $db->table('v_attendance_summary')->get()->getResultArray(),
        ]);
    }

    public function staff()
    {
        $employeeId = (int) session()->get('employee_id');
        return $this->response->setJSON(db_connect()->table('v_attendance_history')
            ->where('employee_id', $employeeId)->orderBy('attendance_date', 'DESC')->get()->getResultArray());
    }
}
