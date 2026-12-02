<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ImageUpload;
use App\Libraries\NotificationMailer;
use App\Models\Employee\EmployeeModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class EmployeeController extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->response->setJSON((new EmployeeModel())->activeProfiles(trim((string) $this->request->getGet('q'))));
    }

    public function inactive(): ResponseInterface
    {
        $builder = db_connect()->table('employees')->select('employee_id, employee_code, first_name, last_name, date_hired, resigned_date, employment_status')->whereIn('employment_status', ['Inactive', 'Resigned']);
        $search = trim((string) $this->request->getGet('q'));
        if ($search !== '') {
            $builder->groupStart();
            foreach (preg_split('/\s+/', $search) ?: [] as $term) {
                $builder->groupStart()->like('first_name', $term)->orLike('last_name', $term)->groupEnd();
            }
            $builder->orLike('employee_code', $search)->orLike('email', $search)->groupEnd();
        }
        return $this->response->setJSON($builder->orderBy('resigned_date', 'DESC')->orderBy('last_name')->get()->getResultArray());
    }

    public function reactivate(int $employeeId): ResponseInterface
    {
        $db = db_connect();
        $db->transBegin();
        $employee = $db->query('SELECT employee_id, employment_status FROM employees WHERE employee_id = ? FOR UPDATE', [$employeeId])->getRowArray();
        if (! $employee || ! in_array($employee['employment_status'], ['Inactive', 'Resigned'], true)) {
            $db->transRollback();
            return $this->response->setStatusCode(404)->setJSON(['message' => 'Inactive employee not found.']);
        }

        $db->table('employees')->where('employee_id', $employeeId)->update(['employment_status' => 'Active']);
        // Restore the existing linked account without changing its credentials.
        $db->table('users')->where('employee_id', $employeeId)->update(['is_active' => 1]);
        if (! $db->transStatus()) {
            $db->transRollback();
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The employee could not be reactivated.']);
        }
        $db->transCommit();
        return $this->response->setJSON(['message' => 'Employee reactivated.']);
    }

    public function create(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $validation = $this->validateEmployee($data);
        if ($validation !== null) return $validation;

        $photoPath = null;
        $db = db_connect();
        $transactionCommitted = false;
        $email = mb_strtolower(trim((string) $data['email']));
        $lockName = 'integrain.employee.' . substr(hash('sha256', $email), 0, 40);
        $emailLock = $db->query('SELECT GET_LOCK(?, 10)', [$lockName])->getRowArray();
        if ((int) reset($emailLock) !== 1) return $this->response->setStatusCode(503)->setJSON(['message' => 'Employee registration is busy. Please try again.']);
        try {
            if (! empty($data['picture']) && str_starts_with((string) $data['picture'], 'data:image/')) {
                $photoPath = ImageUpload::saveDataUri((string) $data['picture'], 'employees');
            }
            $db->transBegin();
            if ($db->table('employees')->where('email', $email)->countAllResults() > 0) {
                $db->transRollback();
                ImageUpload::delete($photoPath, 'employees');
                return $this->response->setStatusCode(409)->setJSON(['message' => 'An employee already uses this email address.']);
            }
            $employeeId = (new EmployeeModel())->insert([
                'employee_code' => 'EMP-' . strtoupper(bin2hex(random_bytes(7))),
                'first_name' => $data['_first_name'],
                'last_name' => $data['_last_name'],
                'position_title' => $data['_position'],
                'email' => $email,
                'contact_no' => null,
                'birth_date' => $data['birthday'],
                'photo_path' => $photoPath,
                'date_hired' => date('Y-m-d'),
                'daily_rate' => 0,
                'employment_status' => 'Active',
            ], true);
            if (! $employeeId) throw new \RuntimeException('Employee could not be saved.');

            // Serialize allocation so the next numeric STAFF account is unique under concurrent registrations.
            $usernameLock = $db->query("SELECT GET_LOCK('integrain.staff.username', 10)")->getRowArray();
            if ((int) reset($usernameLock) !== 1) throw new \RuntimeException('The staff username allocator is busy.');
            $numbers = $db->table('users')->select("MAX(CAST(SUBSTRING(username, 7) AS UNSIGNED)) AS last_number", false)->like('username', 'STAFF-', 'after')->get()->getRowArray();
            $next = (int) ($numbers['last_number'] ?? 0) + 1;
            if ($next > 9999) throw new \RuntimeException('The STAFF username sequence is full.');
            $username = sprintf('STAFF-%04d', $next);
            $temporaryPassword = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
            $userId = $db->table('users')->insert([
                'employee_id' => (int) $employeeId,
                'username' => $username,
                'password_hash' => password_hash($temporaryPassword, PASSWORD_DEFAULT),
                'role' => 'Staff',
                'is_active' => 1,
            ]);
            if (! $userId) throw new \RuntimeException('Employee login could not be created.');
            $invitation = [
                'subject' => 'Welcome to Integrain',
                'message' => "Welcome to Integrain, {$data['_first_name']} {$data['_last_name']}!\n\nYour employee account has been created.\nUsername: {$username}\nTemporary password: {$temporaryPassword}\n\nSign in at: " . site_url('login') . "\nPlease change your temporary password after signing in.",
                'username' => $username,
                'temporary_password' => $temporaryPassword,
                'employee_name' => $data['_first_name'] . ' ' . $data['_last_name'],
            ];
            if (! $db->transStatus()) throw new \RuntimeException('Employee details could not be saved.');
            $db->transCommit();
            $transactionCommitted = true;
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
            $db->query("SELECT RELEASE_LOCK('integrain.staff.username')");

            try {
                $notificationId = NotificationMailer::queue('EmployeeInvitation', (int) $employeeId, $email, $invitation);
                if ($notificationId < 1) throw new \RuntimeException('Invitation record was not created.');
                $delivery = NotificationMailer::deliver($notificationId);
            } catch (Throwable $mailError) {
                log_message('error', 'Employee account created, but its invitation could not be queued ({exception}; code {code}).', [
                    'exception' => $mailError::class,
                    'code' => (string) $mailError->getCode(),
                ]);
                return $this->response->setStatusCode(201)->setJSON([
                    'message' => 'Employee account created, but the invitation could not be prepared. Contact the employee through the configured account recovery process.',
                    'employee_id' => (int) $employeeId, 'email_sent' => false,
                ]);
            }

            return $this->response->setStatusCode(201)->setJSON([
                'message' => $delivery['sent'] ? 'Employee account created and invitation sent.' : 'Employee account created, but the invitation email could not be sent.',
                'employee_id' => (int) $employeeId, 'email_sent' => $delivery['sent'], 'email_message' => $delivery['message'],
            ]);
        } catch (Throwable $e) {
            if (! $transactionCommitted) {
                $db->transRollback();
                ImageUpload::delete($photoPath, 'employees');
            }
            log_message('error', $transactionCommitted
                ? 'Employee account saved but invitation processing failed ({exception}; code {code}).'
                : 'Employee creation failed ({exception}; code {code}).', [
                'exception' => $e::class,
                'code' => (string) $e->getCode(),
            ]);
            if ($transactionCommitted) return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Employee account created, but the invitation could not be completed. Use the account recovery process and check the mail configuration.',
                'employee_id' => (int) $employeeId, 'email_sent' => false,
            ]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The employee could not be saved. Please try again.']);
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
            $db->query("SELECT RELEASE_LOCK('integrain.staff.username')");
        }
    }

    public function update(int $employeeId): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $validation = $this->validateEmployee($data);
        if ($validation !== null) return $validation;
        $model = new EmployeeModel();
        $employee = $model->where('employment_status', 'Active')->find($employeeId);
        if (! $employee) return $this->response->setStatusCode(404)->setJSON(['message' => 'Employee not found.']);
        $email = mb_strtolower(trim((string) $data['email']));
        if (db_connect()->table('employees')->where('email', $email)->where('employee_id !=', $employeeId)->countAllResults() > 0) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Another employee already uses this email address.']);
        }

        $newPhoto = null;
        try {
            if (! empty($data['picture']) && str_starts_with((string) $data['picture'], 'data:image/')) {
                $newPhoto = ImageUpload::saveDataUri((string) $data['picture'], 'employees');
            }
            $saved = $model->update($employeeId, [
                'first_name' => $data['_first_name'],
                'last_name' => $data['_last_name'],
                'position_title' => $data['_position'],
                'email' => $email,
                'birth_date' => $data['birthday'],
                'photo_path' => $newPhoto ?? $employee['photo_path'],
            ]);
            if (! $saved) throw new \RuntimeException('Employee changes could not be saved.');
            if ($newPhoto !== null) ImageUpload::delete($employee['photo_path'], 'employees');

            return $this->response->setJSON(['message' => 'Employee changes saved.']);
        } catch (Throwable $e) {
            ImageUpload::delete($newPhoto, 'employees');
            log_message('error', 'Employee update failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Employee changes could not be saved. Please try again.']);
        }
    }

    public function remove(int $employeeId): ResponseInterface
    {
        $db = db_connect();
        $employee = $db->table('employees')->select('photo_path')->where(['employee_id' => $employeeId, 'employment_status' => 'Active'])->get()->getRowArray();
        if (! $employee) return $this->response->setStatusCode(404)->setJSON(['message' => 'Employee not found.']);

        $db->transBegin();
        $db->table('employees')->where('employee_id', $employeeId)->update(['employment_status' => 'Resigned', 'resigned_date' => date('Y-m-d')]);
        $db->table('users')->where('employee_id', $employeeId)->update(['is_active' => 0]);
        if (! $db->transStatus()) {
            $db->transRollback();
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The employee could not be removed.']);
        }
        $db->transCommit();
        return $this->response->setJSON(['message' => 'Employee removed from the active directory.']);
    }

    public function photo(int $employeeId)
    {
        $row = db_connect()->table('employees')->select('photo_path')->where('employee_id', $employeeId)->get()->getRowArray();
        $path = $row && $row['photo_path'] ? ImageUpload::resolve($row['photo_path'], 'employees') : null;
        if ($path === null) return $this->response->setStatusCode(404)->setBody('Photo not found.');

        $image = getimagesize($path);
        return $this->response->setHeader('Content-Type', $image['mime'])->setHeader('Cache-Control', 'private, max-age=3600')->setBody(file_get_contents($path));
    }

    private function validateEmployee(array &$data): ?ResponseInterface
    {
        $fullName = trim((string) ($data['name'] ?? ''));
        $parts = preg_split('/\s+/', $fullName, 2) ?: [];
        if (count($parts) < 2 || mb_strlen($parts[0]) > 60 || mb_strlen($parts[1]) > 60) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter the employee’s first and last name.']);
        }
        $position = trim((string) ($data['position'] ?? ''));
        if ($position === '' || mb_strlen($position) > 80) return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a position of 80 characters or fewer.']);
        $email = trim((string) ($data['email'] ?? ''));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid email address.']);
        $birthday = (string) ($data['birthday'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
        if (! $date || $date->format('Y-m-d') !== $birthday || $birthday > date('Y-m-d')) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid birthday.']);
        }
        $data['_first_name'] = $parts[0];
        $data['_last_name'] = $parts[1];
        $data['_position'] = $position;
        return null;
    }
}
