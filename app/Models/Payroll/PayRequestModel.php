<?php

namespace App\Models\Payroll;

use CodeIgniter\Model;

class PayRequestModel extends Model
{
    protected $table = 'pay_requests';
    protected $primaryKey = 'request_id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'request_type', 'payroll_transaction_id', 'amount', 'reason', 'request_status', 'decided_by', 'decided_at', 'admin_remarks'];
}
