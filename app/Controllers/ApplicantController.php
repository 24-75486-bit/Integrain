<?php

namespace App\Controllers;

class ApplicantController extends BaseController
{
    public function index()
    {
        return $this->response->setJSON(db_connect()->table('v_applicant_list')->orderBy('date_applied', 'DESC')->get()->getResultArray());
    }
}
