<?php

namespace App\Models\Employee;

use CodeIgniter\Model;

class AttendanceModel extends Model
{
    protected $table = 'attendance_records';
    protected $primaryKey = 'attendance_id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'attendance_date', 'time_in', 'time_out', 'overtime_hours', 'attendance_status', 'remarks'];
}
