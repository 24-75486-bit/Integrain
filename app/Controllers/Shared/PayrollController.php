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

    public function report()
    {
        return $this->response->setJSON(db_connect()->table('v_salary_report')->limit(100)->get()->getResultArray());
    }
}
