<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\User\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $identity = strtolower(trim((string) ($data['identity'] ?? $data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        if ($identity === '' || $password === '') return $this->validationError(['identity' => 'Username or email and password are required.']);

        $user = (new UserModel())->findActiveForLogin($identity);
        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            db_connect()->query('CALL sp_record_failed_login(?)', [$identity]);
            return $this->response->setStatusCode(401)->setJSON(['message' => 'Invalid username/email or password.']);
        }

        (new UserModel())->update($user['user_id'], ['last_login' => date('Y-m-d H:i:s')]);
        db_connect()->query('CALL sp_record_login(?)', [(int) $user['user_id']]);
        session()->regenerate();
        session()->set([
            'isLoggedIn' => true, 'user_id' => (int) $user['user_id'], 'employee_id' => $user['employee_id'] ? (int) $user['employee_id'] : null,
            'role' => $user['role'], 'display_name' => trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: $user['username'],
        ]);
        return $this->response->setJSON(['role' => strtolower($user['role']), 'redirect' => strtolower($user['role']) === 'admin' ? '/admin' : '/staff']);
    }

    public function logout()
    {
        session()->destroy();
        return $this->response->setJSON(['message' => 'Signed out.']);
    }
}
