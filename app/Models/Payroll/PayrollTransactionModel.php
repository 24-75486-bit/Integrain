<?php

namespace App\Models\Payroll;

use CodeIgniter\Model;

class PayrollTransactionModel extends Model
{
    protected $table = 'payroll_transactions';
    protected $primaryKey = 'transaction_id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'period_start', 'period_end', 'days_worked', 'daily_rate', 'basic_pay', 'overtime_hours', 'overtime_pay', 'holiday_pay', 'gross_pay', 'payment_status', 'computed_by', 'released_by', 'released_at'];
}
