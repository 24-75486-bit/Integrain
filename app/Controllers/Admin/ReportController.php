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
        $requestedStart = trim((string) $this->request->getGet('from'));
        $requestedEnd = trim((string) $this->request->getGet('to'));
        $start = $requestedStart === '' ? date('Y-m-01') : $this->validDate($requestedStart);
        $end = $requestedEnd === '' ? date('Y-m-d') : $this->validDate($requestedEnd);
        if ($start === null || $end === null) return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter valid report start and end dates.']);
        if ($start > $end) return $this->response->setStatusCode(422)->setJSON(['message' => 'The report start date must be on or before the end date.']);
        $endExclusive = date('Y-m-d', strtotime($end . ' +1 day'));
        $daysInRange = (int) (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days + 1;
        $activeEmployees = (int) $db->table('employees')->where('employment_status', 'Active')->countAllResults();
        $presentShifts = (int) $db->table('attendance_records')->where('attendance_date >=', $start)->where('attendance_date <', $endExclusive)
            ->whereIn('attendance_status', ['Present', 'Late', 'Half-Day'])->countAllResults();
        $payroll = $db->table('v_salary_report')->select('COUNT(*) AS transaction_count, COALESCE(SUM(net_pay), 0) AS net_total')
            ->where('released_at >=', $start)->where('released_at <', $endExclusive)->get()->getRowArray();
        $applicants = (int) $db->table('applicants')->where('date_applied >=', $start)->where('date_applied <', $endExclusive)->countAllResults();
        $openings = (int) $db->table('job_openings')->where('is_open', 1)->countAllResults();
        $products = (int) $db->table('products')->where('is_available', 1)->countAllResults();
        $period = $start === date('Y-m-01') && $end === date('Y-m-d') ? date('F Y') : $start . ' to ' . $end;

        return $this->response->setJSON([
            'rows' => [
                ['report' => 'Attendance', 'period' => $period, 'summary' => "{$presentShifts} present shifts recorded across {$daysInRange} calendar days; current active workforce: {$activeEmployees} employees."],
                ['report' => 'Payroll', 'period' => $period, 'summary' => number_format((float) $payroll['net_total'], 2) . ' net pay across ' . (int) $payroll['transaction_count'] . ' payroll records.'],
                ['report' => 'Applicants', 'period' => $period, 'summary' => "{$applicants} applications received in this period."],
                ['report' => 'Operations', 'period' => 'Current', 'summary' => "{$openings} open job openings and {$products} available products."],
            ],
        ]);
    }

    private function validDate(string $value): ?string
    {
        if ($value === '') return null;
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
