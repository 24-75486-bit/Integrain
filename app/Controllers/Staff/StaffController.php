<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\Employee\EmployeeModel;

class StaffController extends BaseController
{
    public function portal()
    {
        return $this->request->isAJAX()
            ? view('staff/dashboard/portal')
            : view('home', ['initialRole' => 'staff', 'initialModule' => null]);
    }

    public function profile()
    {
        $employeeId = (int) session()->get('employee_id');
        if ($employeeId < 1) return $this->response->setStatusCode(403)->setJSON(['message' => 'This staff account is not linked to an employee record.']);
        $employee = (new EmployeeModel())->find($employeeId);
        if (! $employee || $employee['employment_status'] !== 'Active') return $this->response->setStatusCode(404)->setJSON(['message' => 'Active employee profile not found.']);
        $db = db_connect();
        $settings = $db->table('payroll_settings')->whereIn('setting_key', ['overtime_multiplier', 'work_hours_per_day'])->get()->getResultArray();
        $payrollSettings = array_column($settings, 'setting_value', 'setting_key');
        $outstandingAdvance = $db->query("SELECT COALESCE(SUM(GREATEST(pr.amount - COALESCE(d.deducted, 0), 0)), 0) AS amount
            FROM pay_requests pr
            LEFT JOIN (SELECT request_id, SUM(amount) AS deducted FROM advance_deductions GROUP BY request_id) d ON d.request_id = pr.request_id
            WHERE pr.employee_id = ? AND pr.request_type = 'Paycheck Advance' AND pr.request_status = 'Approved'", [$employeeId])->getRowArray();
        return $this->response->setJSON([
            'employee_id' => $employeeId,
            'name' => trim($employee['first_name'] . ' ' . $employee['last_name']),
            'daily_rate' => (float) $employee['daily_rate'],
            'work_hours_per_day' => (float) ($payrollSettings['work_hours_per_day'] ?? 8),
            'overtime_multiplier' => (float) ($payrollSettings['overtime_multiplier'] ?? 1),
            'outstanding_advance' => (float) ($outstandingAdvance['amount'] ?? 0),
        ]);
    }
}
