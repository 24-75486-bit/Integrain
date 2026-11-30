<?php

namespace App\Controllers\Shared;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function admin()
    {
        $db = db_connect();
        $start = date('Y-m-01');
        $end = date('Y-m-d', strtotime('tomorrow'));
        $activeEmployees = (int) $db->table('employees')->where('employment_status', 'Active')->countAllResults();
        $presentToday = (int) $db->table('attendance_records')->where('attendance_date', date('Y-m-d'))->whereIn('attendance_status', ['Present', 'Late', 'Half-Day'])->countAllResults();
        $payroll = $db->table('v_salary_report')->select('COALESCE(SUM(net_pay), 0) AS total')->where('released_at >=', $start)->where('released_at <', $end)->get()->getRowArray();
        $payrollParts = $db->table('v_salary_report')->select('COALESCE(SUM(basic_pay), 0) AS basic, COALESCE(SUM(overtime_pay), 0) AS overtime, COALESCE(SUM(holiday_pay), 0) AS holiday, COALESCE(SUM(advance_deduction + adjustments_total), 0) AS deductions')
            ->where('released_at >=', $start)->where('released_at <', $end)->get()->getRowArray();
        $transactions = $db->table('v_salary_report')->select("'Salary' AS txn_type, net_pay AS amount, DATE(released_at) AS txn_date, payment_status AS txn_status")
            ->where('payment_status', 'Released')->where('released_at IS NOT NULL', null, false)->orderBy('released_at', 'DESC')->limit(5)->get()->getResultArray();
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $attendanceRows = $db->table('attendance_records')->select('attendance_date, attendance_status, COUNT(*) AS row_count')->where('attendance_date >=', $weekStart)->where('attendance_date <=', date('Y-m-d'))->groupBy('attendance_date, attendance_status')->get()->getResultArray();
        $attendanceByDate = [];
        foreach ($attendanceRows as $row) $attendanceByDate[$row['attendance_date']][$row['attendance_status']] = (int) $row['row_count'];
        $attendanceWeek = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $date = date('Y-m-d', strtotime("-{$offset} days"));
            $dayRows = $attendanceByDate[$date] ?? [];
            $present = array_sum(array_intersect_key($dayRows, array_flip(['Present', 'Late', 'Half-Day'])));
            $attendanceWeek[] = ['day' => date('D', strtotime($date)), 'present' => $present, 'absent' => max(0, $activeEmployees - $present)];
        }
        return $this->response->setJSON([
            'employees' => $activeEmployees,
            'present' => $presentToday,
            'attendance_rate' => $activeEmployees > 0 ? (int) round($presentToday / $activeEmployees * 100) : 0,
            'payroll' => (float) ($payroll['total'] ?? 0),
            'payroll_parts' => array_map('floatval', $payrollParts ?? []),
            'transactions' => $transactions,
            'attendance_week' => $attendanceWeek,
            'applicants' => (int) $db->table('applicants')->where('application_status', 'Pending')->countAllResults(),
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
