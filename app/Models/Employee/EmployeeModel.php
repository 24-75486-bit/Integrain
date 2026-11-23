<?php

namespace App\Models\Employee;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table = 'employees';
    protected $primaryKey = 'employee_id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = ['employee_code', 'first_name', 'middle_name', 'last_name', 'contact_no', 'email', 'address', 'date_hired', 'daily_rate', 'employment_status'];

    public function activeProfiles(): array
    {
        return $this->where('employment_status', 'Active')->orderBy('last_name')->findAll();
    }
}
