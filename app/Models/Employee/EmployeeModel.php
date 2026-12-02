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

    public function activeProfiles(string $search = ''): array
    {
        $rows = $this->db->table('employees e')
            ->select("e.employee_id AS id, e.employee_id, e.employee_code, CONCAT(e.first_name, ' ', e.last_name) AS name, e.position_title AS position, e.email, e.contact_no, e.birth_date AS birthday, e.photo_path, e.daily_rate, e.employment_status, a.time_in, a.time_out, (SELECT n.notification_id FROM email_notifications n WHERE n.notification_type = 'EmployeeInvitation' AND n.entity_id = e.employee_id AND n.status = 'Failed' ORDER BY n.notification_id DESC LIMIT 1) AS failed_invitation_id")
            ->join('attendance_records a', 'a.employee_id = e.employee_id AND a.attendance_date = CURDATE()', 'left', false)
            ->where('e.employment_status', 'Active');
        if ($search !== '') {
            $rows->groupStart()->like('e.first_name', $search)->orLike('e.last_name', $search)->orLike('e.email', $search)
                ->orLike('e.contact_no', $search)->orLike('e.employee_code', $search)->orLike('e.position_title', $search)->groupEnd();
        }
        $rows = $rows->orderBy('e.last_name')->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['picture'] = empty($row['photo_path']) ? '' : site_url('api/admin/employees/' . $row['employee_id'] . '/photo');
        }
        unset($row);

        return $rows;
    }
}
