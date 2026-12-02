<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ImageUpload;
use App\Models\Employee\EmployeeModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class EmployeeController extends BaseController
{
    public function index(): ResponseInterface
    {
        return $this->response->setJSON((new EmployeeModel())->activeProfiles());
    }

    public function create(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $validation = $this->validateEmployee($data);
        if ($validation !== null) return $validation;

        $photoPath = null;
        try {
            if (! empty($data['picture']) && str_starts_with((string) $data['picture'], 'data:image/')) {
                $photoPath = ImageUpload::saveDataUri((string) $data['picture'], 'employees');
            }
            $employeeId = (new EmployeeModel())->insert([
                'employee_code' => 'EMP-' . strtoupper(bin2hex(random_bytes(7))),
                'first_name' => $data['_first_name'],
                'last_name' => $data['_last_name'],
                'position_title' => trim((string) ($data['position'] ?? '')) ?: null,
                'birth_date' => $data['birthday'],
                'photo_path' => $photoPath,
                'date_hired' => date('Y-m-d'),
                'daily_rate' => isset($data['daily_rate']) && is_numeric($data['daily_rate']) ? max(0, (float) $data['daily_rate']) : 0,
                'employment_status' => 'Active',
            ], true);
            if (! $employeeId) throw new \RuntimeException('Employee could not be saved.');

            return $this->response->setStatusCode(201)->setJSON(['message' => 'Employee saved.', 'employee_id' => (int) $employeeId]);
        } catch (Throwable $e) {
            ImageUpload::delete($photoPath, 'employees');
            log_message('error', 'Employee creation failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The employee could not be saved. Please try again.']);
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

        $newPhoto = null;
        try {
            if (! empty($data['picture']) && str_starts_with((string) $data['picture'], 'data:image/')) {
                $newPhoto = ImageUpload::saveDataUri((string) $data['picture'], 'employees');
            }
            $saved = $model->update($employeeId, [
                'first_name' => $data['_first_name'],
                'last_name' => $data['_last_name'],
                'position_title' => trim((string) ($data['position'] ?? '')) ?: null,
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
        $db->table('employees')->where('employee_id', $employeeId)->update(['employment_status' => 'Resigned']);
        $db->table('users')->where('employee_id', $employeeId)->update(['is_active' => 0]);
        if (! $db->transStatus()) {
            $db->transRollback();
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The employee could not be removed.']);
        }
        $db->transCommit();
        ImageUpload::delete($employee['photo_path'], 'employees');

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
        if (mb_strlen($position) > 80) return $this->response->setStatusCode(422)->setJSON(['message' => 'Position must be 80 characters or fewer.']);
        $birthday = (string) ($data['birthday'] ?? '');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthday);
        if (! $date || $date->format('Y-m-d') !== $birthday || $birthday > date('Y-m-d')) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a valid birthday.']);
        }
        $data['_first_name'] = $parts[0];
        $data['_last_name'] = $parts[1];
        return null;
    }
}
