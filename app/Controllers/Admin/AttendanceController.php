<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class AttendanceController extends BaseController
{
    public function index(): ResponseInterface
    {
        $today = date('Y-m-d');
        $from = $this->validDate((string) $this->request->getGet('from')) ?? date('Y-m-01');
        $to = $this->validDate((string) $this->request->getGet('to')) ?? $today;
        if ($from > $to) return $this->response->setStatusCode(422)->setJSON(['message' => 'The start date must be before the end date.']);

        $rows = db_connect()->table('v_attendance_history')
            ->where('attendance_date >=', $from)->where('attendance_date <=', $to)
            ->orderBy('attendance_date', 'DESC')->orderBy('employee_name')->limit(500)->get()->getResultArray();

        $activeEmployees = (int) db_connect()->table('employees')->where('employment_status', 'Active')->countAllResults();
        $presentToday = (int) db_connect()->table('attendance_records')->where('attendance_date', $today)->whereIn('attendance_status', ['Present', 'Late', 'Half-Day'])->countAllResults();
        return $this->response->setJSON([
            'rows' => $rows,
            'from' => $from,
            'to' => $to,
            'stats' => [
                'active_employees' => $activeEmployees,
                'present_today' => $presentToday,
                'absent_count' => max(0, $activeEmployees - $presentToday),
                'attendance_rate' => $activeEmployees > 0 ? (int) round($presentToday / $activeEmployees * 100) : 0,
            ],
        ]);
    }

    public function save(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $employeeId = (int) ($data['employee_id'] ?? 0);
        $date = $this->validDate((string) ($data['attendance_date'] ?? $data['date'] ?? ''));
        $timeIn = $this->validTime($data['time_in'] ?? null);
        $timeOut = $this->validTime($data['time_out'] ?? null);
        $status = (string) ($data['attendance_status'] ?? $data['status'] ?? 'Present');
        $statuses = ['Present', 'Late', 'Half-Day', 'Absent', 'On Leave'];
        $overtime = $data['overtime_hours'] ?? 0;
        $remarks = trim((string) ($data['remarks'] ?? ''));
        if ($employeeId < 1 || $date === null || ! in_array($status, $statuses, true)
            || ($data['time_in'] ?? null) !== null && $timeIn === null
            || ($data['time_out'] ?? null) !== null && $timeOut === null
            || ! is_numeric($overtime) || (float) $overtime < 0 || (float) $overtime > 99.99
            || mb_strlen($remarks) > 255) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid employee, date, time, status, and overtime value.']);
        }
        if ($timeIn !== null && $timeOut !== null && $timeOut < $timeIn) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Time out must be after time in.']);
        }

        $db = db_connect();
        if (! $db->table('employees')->where(['employee_id' => $employeeId, 'employment_status' => 'Active'])->countAllResults()) {
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Active employee not found.']);
        }

        try {
            $db->transBegin();
            if ($db->table('payroll_transactions')->where('employee_id', $employeeId)->where('period_start <=', $date)->where('period_end >=', $date)->countAllResults()) {
                $db->transRollback();
                return $this->response->setStatusCode(409)->setJSON(['message' => 'Attendance is locked because salary for this date has already been computed.']);
            }
            $existing = $db->table('attendance_records')->select('attendance_id')->where(['employee_id' => $employeeId, 'attendance_date' => $date])->get()->getRowArray();
            $record = [
                'time_in' => $status === 'Absent' || $status === 'On Leave' ? null : $timeIn,
                'time_out' => $status === 'Absent' || $status === 'On Leave' ? null : $timeOut,
                'attendance_status' => $status,
                'overtime_hours' => round((float) $overtime, 2),
                'remarks' => $remarks !== '' ? $remarks : null,
            ];
            if ($existing) {
                $db->table('attendance_records')->where('attendance_id', $existing['attendance_id'])->update($record);
                $recordId = (int) $existing['attendance_id'];
                $action = 'ADMIN_EDIT';
            } else {
                $db->table('attendance_records')->insert($record + ['employee_id' => $employeeId, 'attendance_date' => $date]);
                $recordId = (int) $db->insertID();
                $action = 'ADMIN_ENTRY';
            }
            $db->table('audit_logs')->insert([
                'table_name' => 'attendance_records',
                'record_id' => $recordId,
                'action' => $action,
                'details' => "Set {$status} for employee {$employeeId} on {$date}",
                'performed_by' => (int) session()->get('user_id'),
            ]);
            if (! $db->transStatus()) throw new \RuntimeException('Attendance could not be saved.');
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Attendance save failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Attendance could not be saved. Please try again.']);
        }

        return $this->response->setJSON(['message' => 'Attendance saved.', 'attendance_id' => $recordId]);
    }

    private function validDate(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function validTime($value): ?string
    {
        if ($value === null || $value === '') return null;
        $value = (string) $value;
        $normalized = strlen($value) === 5 ? $value . ':00' : $value;
        $time = \DateTimeImmutable::createFromFormat('!H:i:s', $normalized);
        return $time && $time->format('H:i:s') === $normalized ? $normalized : null;
    }
}
