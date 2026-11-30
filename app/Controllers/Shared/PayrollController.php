<?php

namespace App\Controllers\Shared;

use App\Controllers\BaseController;

class PayrollController extends BaseController
{
    public function mine()
    {
        return $this->response->setJSON(db_connect()->table('v_transaction_history')
            ->where('employee_id', (int) session()->get('employee_id'))->orderBy('txn_date', 'DESC')->get()->getResultArray());
    }

    public function myPayslips()
    {
        $employeeId = (int) session()->get('employee_id');
        if ($employeeId < 1) return $this->response->setStatusCode(403)->setJSON(['message' => 'This staff account is not linked to an employee record.']);
        $rows = db_connect()->table('v_payroll_detail')
            ->select('transaction_id, period_start, period_end, days_worked, daily_rate, basic_pay, overtime_hours, overtime_pay, holiday_pay, adjustments_total, advance_deduction, gross_pay, net_pay, payment_status, released_at')
            ->where('employee_id', $employeeId)->orderBy('period_end', 'DESC')->get()->getResultArray();
        return $this->response->setJSON($rows);
    }

    public function report()
    {
        return $this->response->setJSON(db_connect()->table('v_salary_report')->limit(100)->get()->getResultArray());
    }

    public function summary()
    {
        $db = db_connect();
        $start = date('Y-m-01', strtotime('first day of previous month'));
        $end = date('Y-m-t', strtotime('first day of previous month'));
        $employees = $db->query("SELECT e.employee_id AS id, CONCAT(e.first_name, ' ', e.last_name) AS name,
                e.daily_rate, ROUND(fn_payable_days(e.employee_id, ?, ?) * e.daily_rate, 2) AS estimated_basic,
                t.transaction_id, t.payment_status, d.basic_pay, d.gross_pay, d.advance_deduction, d.net_pay, t.released_at
            FROM employees e
            LEFT JOIN payroll_transactions t ON t.employee_id = e.employee_id AND t.period_start = ? AND t.period_end = ?
            LEFT JOIN v_payroll_detail d ON d.transaction_id = t.transaction_id
            WHERE e.employment_status = 'Active'
            ORDER BY e.last_name, e.first_name", [$start, $end, $start, $end])->getResultArray();

        foreach ($employees as &$employee) {
            $employee['id'] = (int) $employee['id'];
            $employee['daily_rate'] = (float) $employee['daily_rate'];
            $employee['basic_pay'] = $employee['basic_pay'] === null ? (float) $employee['estimated_basic'] : (float) $employee['basic_pay'];
            $employee['gross_pay'] = $employee['gross_pay'] === null ? $employee['basic_pay'] : (float) $employee['gross_pay'];
            $employee['advance_deduction'] = (float) ($employee['advance_deduction'] ?? 0);
            $employee['net_pay'] = $employee['net_pay'] === null ? $employee['gross_pay'] : (float) $employee['net_pay'];
            $employee['transaction_id'] = $employee['transaction_id'] === null ? null : (int) $employee['transaction_id'];
            $employee['allowance'] = 0;
            $employee['status'] = $employee['payment_status'] ?? 'Awaiting approval';
            unset($employee['estimated_basic'], $employee['payment_status']);
        }
        unset($employee);

        $advances = $db->query("SELECT employee_id, SUM(amount) AS amount FROM pay_requests
            WHERE request_type = 'Paycheck Advance' AND request_status = 'Approved'
              AND decided_at >= ? AND decided_at < DATE_ADD(?, INTERVAL 1 DAY)
            GROUP BY employee_id", [$start, $end])->getResultArray();
        $approvedAdvances = [];
        foreach ($advances as $advance) $approvedAdvances[(int) $advance['employee_id']] = (float) $advance['amount'];
        foreach ($employees as &$employee) $employee['approved_advances'] = $approvedAdvances[$employee['id']] ?? 0;
        unset($employee);

        return $this->response->setJSON(['period_start' => $start, 'period_end' => $end, 'employees' => $employees]);
    }

    public function requests()
    {
        return $this->response->setJSON($this->requestRows());
    }

    public function myRequests()
    {
        return $this->response->setJSON($this->requestRows((int) session()->get('employee_id')));
    }

    public function submitRequest()
    {
        $data = $this->request->getJSON(true) ?? [];
        $type = (string) ($data['request_type'] ?? 'Paycheck Advance');
        $amount = $data['amount'] ?? null;
        $transactionId = (int) ($data['payroll_transaction_id'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));
        if (! in_array($type, ['Paycheck Advance', 'Salary Request'], true) || $reason === '' || mb_strlen($reason) > 255) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a request type and enter a reason up to 255 characters.']);
        }
        if ($type === 'Paycheck Advance' && (! is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 99999999.99)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid advance amount greater than zero.']);
        }
        if ($type === 'Salary Request' && $transactionId < 1) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a computed salary record to request.']);
        }
        $employeeId = (int) session()->get('employee_id');
        if ($employeeId < 1) return $this->response->setStatusCode(403)->setJSON(['message' => 'This staff account is not linked to an employee record.']);

        if ($type === 'Salary Request') {
            $salary = db_connect()->table('v_payroll_detail')->select('transaction_id')
                ->where(['employee_id' => $employeeId, 'transaction_id' => $transactionId, 'payment_status' => 'Computed'])
                ->where('net_pay >', 0)->get()->getRowArray();
            if (! $salary) return $this->response->setStatusCode(422)->setJSON(['message' => 'That salary record is unavailable for release.']);
        }

        try {
            $requestAmount = $type === 'Paycheck Advance' ? round((float) $amount, 2) : null;
            $requestTransaction = $type === 'Salary Request' ? $transactionId : null;
            $result = db_connect()->query('CALL sp_record_pay_request(?, ?, ?, ?, ?)', [$employeeId, $type, $requestAmount, $reason, $requestTransaction]);
            $row = $result->getRowArray();
            $result->freeResult();
            return $this->response->setStatusCode(201)->setJSON(['message' => 'Salary advance request submitted.', 'request_id' => (int) ($row['request_id'] ?? 0)]);
        } catch (\Throwable $e) {
            log_message('error', 'Salary request save failed: {message}', ['message' => $e->getMessage()]);
            $message = str_contains($e->getMessage(), 'pending request') ? 'You already have a pending request.' : 'The request could not be saved. Please try again.';
            return $this->response->setStatusCode(409)->setJSON(['message' => $message]);
        }
    }

    public function reviewRequest(int $requestId)
    {
        $data = $this->request->getJSON(true) ?? [];
        $decision = (string) ($data['decision'] ?? '');
        $remarks = trim((string) ($data['remarks'] ?? ''));
        if (! in_array($decision, ['Approved', 'Rejected'], true) || mb_strlen($remarks) > 255) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose approve or reject and keep remarks within 255 characters.']);
        }
        try {
            $result = db_connect()->query('CALL sp_review_pay_request(?, ?, ?, ?)', [$requestId, (int) session()->get('user_id'), $decision, $remarks !== '' ? $remarks : null]);
            $result->freeResult();
            return $this->response->setJSON(['message' => 'Salary request ' . strtolower($decision) . '.']);
        } catch (\Throwable $e) {
            log_message('error', 'Salary request review failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(409)->setJSON(['message' => 'That request was already reviewed or could not be updated.']);
        }
    }

    public function process()
    {
        $data = $this->request->getJSON(true) ?? [];
        $employeeId = (int) ($data['employee_id'] ?? 0);
        $start = $this->validDate((string) ($data['period_start'] ?? ''));
        $end = $this->validDate((string) ($data['period_end'] ?? ''));
        if ($employeeId < 1 || $start === null || $end === null || $start > $end || (strtotime($end) - strtotime($start)) > 62 * 86400) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter an employee and valid payroll period.']);
        }

        $db = db_connect();
        $employee = $db->table('employees')->select('employee_id, daily_rate')->where(['employee_id' => $employeeId, 'employment_status' => 'Active'])->get()->getRowArray();
        if (! $employee) return $this->response->setStatusCode(404)->setJSON(['message' => 'Active employee not found.']);
        if ((float) $employee['daily_rate'] <= 0) return $this->response->setStatusCode(422)->setJSON(['message' => 'Set a daily pay rate for this employee before processing salary.']);

        try {
            $transaction = $db->table('payroll_transactions')->where(['employee_id' => $employeeId, 'period_start' => $start, 'period_end' => $end])->get()->getRowArray();
            if (! $transaction) {
                $overlap = $db->table('payroll_transactions')->where('employee_id', $employeeId)->where('period_start <=', $end)->where('period_end >=', $start)->countAllResults();
                if ($overlap) return $this->response->setStatusCode(409)->setJSON(['message' => 'An existing payroll period overlaps these dates.']);
                $result = $db->query('CALL sp_compute_salary(?, ?, ?, ?)', [$employeeId, $start, $end, (int) session()->get('user_id')]);
                $result->freeResult();
                $transaction = $db->table('payroll_transactions')->where(['employee_id' => $employeeId, 'period_start' => $start, 'period_end' => $end])->get()->getRowArray();
            }
            if (! $transaction) throw new \RuntimeException('Payroll computation did not create a transaction.');
            if ($transaction['payment_status'] === 'Released') {
                return $this->response->setStatusCode(409)->setJSON(['message' => 'Salary for this period has already been released.']);
            }
            $result = $db->query('CALL sp_release_salary(?, ?)', [(int) $transaction['transaction_id'], (int) session()->get('user_id')]);
            $result->freeResult();
            return $this->response->setJSON(['message' => 'Salary computed and released.', 'transaction_id' => (int) $transaction['transaction_id']]);
        } catch (\Throwable $e) {
            log_message('error', 'Payroll processing failed: {message}', ['message' => $e->getMessage()]);
            $message = str_contains($e->getMessage(), 'settings are incomplete')
                ? 'Payroll settings are incomplete. Ask an administrator to configure them.'
                : (str_contains($e->getMessage(), 'already computed') ? 'Salary already exists for an overlapping period.' : 'Salary could not be processed. Please try again.');
            return $this->response->setStatusCode(409)->setJSON(['message' => $message]);
        }
    }

    private function requestRows(?int $employeeId = null): array
    {
        $builder = db_connect()->table('v_pay_request_detail r')
            ->select('r.request_id AS id, r.employee_id, CONCAT(e.first_name, \' \', e.last_name) AS employee_name, r.request_type, r.amount, r.reason, r.request_status AS status, r.requested_at, r.decided_at, r.admin_remarks')
            ->join('employees e', 'e.employee_id = r.employee_id')->orderBy('r.requested_at', 'DESC');
        if ($employeeId !== null) $builder->where('r.employee_id', $employeeId);
        return $builder->get()->getResultArray();
    }

    private function validDate(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
