<?php

namespace App\Models\Applicant;

use CodeIgniter\Model;

class ApplicantModel extends Model
{
    protected $table = 'applicants';
    protected $primaryKey = 'applicant_id';
    protected $returnType = 'array';
    protected $allowedFields = ['job_opening_id', 'first_name', 'last_name', 'contact_no', 'birth_date', 'email', 'address', 'resume_path', 'message', 'application_status', 'admin_remarks', 'decided_by', 'decided_at'];
}
