<?php

namespace App\Models\User;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'user_id';
    protected $returnType = 'array';
    protected $allowedFields = ['employee_id', 'username', 'password_hash', 'role', 'is_active', 'last_login'];

    public function findActiveForLogin(string $identity): ?array
    {
        return $this->select('users.*, employees.first_name, employees.last_name, employees.email')
            ->join('employees', 'employees.employee_id = users.employee_id', 'left')
            ->groupStart()->where('users.username', $identity)->orWhere('employees.email', $identity)->groupEnd()
            ->where('users.is_active', 1)->first();
    }
}
