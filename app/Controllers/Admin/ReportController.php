<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ReportController extends BaseController
{
    public function attendance()
    {
        return $this->response->setJSON(db_connect()->table('v_attendance_history')->orderBy('attendance_date', 'DESC')->limit(100)->get()->getResultArray());
    }
}
