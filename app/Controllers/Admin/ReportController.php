<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ReportController extends BaseController
{
    public function attendance()
    {
        return $this->response->setJSON(db_connect()->table('v_attendance_history')->orderBy('attendance_date', 'DESC')->limit(100)->get()->getResultArray());
    }

    public function summary()
    {
        $db = db_connect();
        $start = date('Y-m-01');
        $endExclusive = date('Y-m-d', strtotime('tomorrow'));
        $activeEmployees = (int) $db->table('employees')->where('employment_status', 'Active')->countAllResults();
        $presentToday = (int) $db->table('attendance_records')->where('attendance_date', date('Y-m-d'))->whereIn('attendance_status', ['Present', 'Late', 'Half-Day'])->countAllResults();
        $payroll = $db->table('v_salary_report')->select('COUNT(*) AS transaction_count, COALESCE(SUM(net_pay), 0) AS net_total')
            ->where('released_at >=', $start)->where('released_at <', $endExclusive)->get()->getRowArray();
        $applicants = (int) $db->table('applicants')->where('date_applied >=', $start)->where('date_applied <', $endExclusive)->countAllResults();
        $openings = (int) $db->table('job_openings')->where('is_open', 1)->countAllResults();
        $products = (int) $db->table('products')->where('is_available', 1)->countAllResults();
        $attendanceRate = $this->percentage($presentToday, $activeEmployees);

        return $this->response->setJSON([
            'rows' => [
                ['report' => 'Attendance', 'period' => date('F Y'), 'summary' => "{$presentToday} of {$activeEmployees} active employees present today ({$attendanceRate}%)."],
                ['report' => 'Payroll', 'period' => date('F Y'), 'summary' => number_format((float) $payroll['net_total'], 2) . ' net pay across ' . (int) $payroll['transaction_count'] . ' payroll records.'],
                ['report' => 'Applicants', 'period' => date('F Y'), 'summary' => "{$applicants} applications received this month."],
                ['report' => 'Operations', 'period' => 'Current', 'summary' => "{$openings} open job openings and {$products} available products."],
            ],
        ]);
    }

    private function percentage(int $count, int $total): int
    {
        return $total > 0 ? (int) round(($count / $total) * 100) : 0;
    }
}
