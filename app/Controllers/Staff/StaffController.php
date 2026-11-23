<?php

namespace App\Controllers\Staff;

use App\Controllers\BaseController;

class StaffController extends BaseController
{
    public function portal() { return view('staff/dashboard/portal'); }
}
