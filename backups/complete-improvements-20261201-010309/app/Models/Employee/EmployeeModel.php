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
    protected $allowedFields = ['employee_code', 'first_name', 'middle_name', 'last_name', 'position_title', 'birth_date', 'photo_path', 'contact_no', 'email', 'address', 'date_hired', 'daily_rate', 'employment_status'];

    public function activeProfiles(): array
    {
        $rows = $this->db->table('employees e')
            ->select("e.employee_id AS id, e.employee_id, e.employee_code, CONCAT(e.first_name, ' ', e.last_name) AS name, e.position_title AS position, e.birth_date AS birthday, e.photo_path, e.daily_rate, e.employment_status, a.time_in, a.time_out")
            ->join('attendance_records a', 'a.employee_id = e.employee_id AND a.attendance_date = CURDATE()', 'left', false)
            ->where('e.employment_status', 'Active')->orderBy('e.last_name')->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['picture'] = empty($row['photo_path']) ? '' : site_url('api/admin/employees/' . $row['employee_id'] . '/photo');
        }
        unset($row);

        return $rows;
    }
}
