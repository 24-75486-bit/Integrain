<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Models\User\UserModel;

class AuthController extends BaseController
{
    private const OTP_LIFETIME_MINUTES = 10;
    private const OTP_RESEND_SECONDS = 60;
    private const OTP_MAX_ATTEMPTS = 5;
    private const OTP_MAX_REQUESTS_PER_HOUR = 5;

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

    public function requestPasswordReset()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $identity = strtolower(trim((string) ($data['identity'] ?? '')));
        if ($identity === '' || strlen($identity) > 100) {
            return $this->response->setStatusCode(400)->setJSON(['message' => 'Enter your username or email address.']);
        }

        $db = db_connect();
        $now = time();
        $db->transBegin();
        $user = (new UserModel())->select('users.user_id, employees.email')
            ->join('employees', 'employees.employee_id = users.employee_id', 'inner')
            ->groupStart()->where('users.username', $identity)->orWhere('employees.email', $identity)->groupEnd()
            ->where('users.is_active', 1)->where('employees.email IS NOT NULL', null, false)
            ->where('employees.email !=', '')->first();

        if ($user) {
            $row = $db->query('SELECT * FROM password_reset_otps WHERE user_id = ? FOR UPDATE', [$user['user_id']])->getRowArray();
            if ($row && strtotime($row['last_sent_at']) > $now - self::OTP_RESEND_SECONDS) {
                $db->transCommit();
                return $this->genericResetResponse();
            }
            if ($row && (int) $row['request_count'] >= self::OTP_MAX_REQUESTS_PER_HOUR && strtotime($row['window_started_at']) > $now - 3600) {
                $db->transCommit();
                return $this->genericResetResponse();
            }

            $otp = (string) random_int(100000, 999999);
            $windowStarted = $row && strtotime($row['window_started_at']) > $now - 3600 ? $row['window_started_at'] : date('Y-m-d H:i:s', $now);
            $requestCount = $row && $windowStarted === $row['window_started_at'] ? (int) $row['request_count'] + 1 : 1;
            $record = [
                'user_id' => (int) $user['user_id'],
                'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                'expires_at' => date('Y-m-d H:i:s', $now + self::OTP_LIFETIME_MINUTES * 60),
                'last_sent_at' => date('Y-m-d H:i:s', $now),
                'window_started_at' => $windowStarted,
                'request_count' => $requestCount,
                'attempt_count' => 0,
            ];
            $row ? $db->table('password_reset_otps')->where('user_id', $user['user_id'])->update($record) : $db->table('password_reset_otps')->insert($record);
            $db->transCommit();

            $email = service('email');
            $email->setTo($user['email']);
            $email->setSubject('Your Integrain password reset code');
            $email->setMessage("Your Integrain password reset code is {$otp}. It expires in 10 minutes. If you did not request this, you can ignore this email.");
            if (! $email->send()) {
                log_message('error', 'Password reset email could not be sent for user ID {userId}.', ['userId' => $user['user_id']]);
            }
            $email->clear(true);
        }

        return $this->genericResetResponse();
    }

    public function resetPassword()
    {
        $data = $this->request->getJSON(true) ?: $this->request->getPost();
        $identity = strtolower(trim((string) ($data['identity'] ?? '')));
        $otp = trim((string) ($data['otp'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        if ($identity === '' || ! preg_match('/^\d{6}$/', $otp) || strlen($password) < 8 || strlen($password) > 72) {
            return $this->response->setStatusCode(400)->setJSON(['message' => 'Enter the six-digit code and a password with at least 8 characters.']);
        }

        $db = db_connect();
        $db->transBegin();
        $user = (new UserModel())->select('users.user_id')
            ->join('employees', 'employees.employee_id = users.employee_id', 'inner')
            ->groupStart()->where('users.username', $identity)->orWhere('employees.email', $identity)->groupEnd()
            ->where('users.is_active', 1)->first();
        $row = $user ? $db->query('SELECT * FROM password_reset_otps WHERE user_id = ? FOR UPDATE', [$user['user_id']])->getRowArray() : null;

        if (! $row || strtotime($row['expires_at']) <= time() || (int) $row['attempt_count'] >= self::OTP_MAX_ATTEMPTS) {
            $db->transCommit();
            return $this->response->setStatusCode(400)->setJSON(['message' => 'That code is invalid or expired. Request a new code and try again.']);
        }
        if (! password_verify($otp, $row['otp_hash'])) {
            $db->table('password_reset_otps')->where('user_id', $user['user_id'])->update(['attempt_count' => (int) $row['attempt_count'] + 1]);
            $db->transCommit();
            return $this->response->setStatusCode(400)->setJSON(['message' => 'That code is invalid or expired. Request a new code and try again.']);
        }

        (new UserModel())->update($user['user_id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        $db->table('password_reset_otps')->where('user_id', $user['user_id'])->delete();
        $db->transCommit();
        return $this->response->setJSON(['message' => 'Your password has been reset. You can now sign in.']);
    }

    private function genericResetResponse()
    {
        return $this->response->setJSON(['message' => 'If an active account matches those details, a reset code has been sent to its email address.']);
    }
}
