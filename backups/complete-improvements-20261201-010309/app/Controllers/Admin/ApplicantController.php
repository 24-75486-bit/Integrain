<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Applicant\ApplicantModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class ApplicantController extends BaseController
{
    private const STATUSES = ['Pending', 'Under Review', 'Accepted', 'Rejected'];
    private const MAX_UPLOAD_BYTES = 5_242_880;

    public function index(): ResponseInterface
    {
        $rows = db_connect()->table('applicants a')
            ->select('a.applicant_id, a.first_name, a.last_name, a.contact_no, a.email, a.address, a.message, a.application_status, a.date_applied, j.description AS applied_for')
            ->join('job_openings j', 'j.opening_id = a.job_opening_id')
            ->orderBy('a.date_applied', 'DESC')->get()->getResultArray();
        foreach ($rows as &$row) $row['download_url'] = site_url('api/admin/applicants/' . $row['applicant_id'] . '/resume');
        return $this->response->setJSON($rows);
    }

    public function submit(): ResponseInterface
    {
        $file = $this->request->getFile('resume');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid DOCX or PDF resume file.']);
        }
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The resume must be 5 MB or smaller.']);
        }
        $extension = strtolower($file->getClientExtension());
        $mime = strtolower((string) $file->getMimeType());
        $mimeAllowed = $extension === 'pdf'
            ? $mime === 'application/pdf'
            : ($extension === 'docx' && in_array($mime, ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'], true));
        if (! in_array($extension, ['pdf', 'docx'], true) || ! $mimeAllowed) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Only valid DOCX and PDF resume files are accepted.']);
        }

        $conversationId = (int) session()->get('chat_conversation_id');
        if (! $conversationId) return $this->response->setStatusCode(409)->setJSON(['message' => 'Please complete the resume steps in the assistant before submitting.']);
        $draftRow = db_connect()->table('chat_resume_drafts')->where('conversation_id', $conversationId)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
        if (! $draftRow || empty($draftRow['opening_id'])) return $this->response->setStatusCode(409)->setJSON(['message' => 'Your application details have expired. Please start again in the assistant.']);
        $state = json_decode((string) $draftRow['draft_json'], true) ?: [];
        $draft = $state['draft'] ?? [];
        $generatedName = basename((string) ($draftRow['generated_resume_path'] ?? ''));
        $generatedPath = WRITEPATH . 'generated-resumes' . DIRECTORY_SEPARATOR . $generatedName;
        if (($state['stage'] ?? '') !== 'ready' || $generatedName === '' || ! is_file($generatedPath)) {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Please finish and generate your resume in the assistant before submitting an application.']);
        }
        $fullName = trim((string) ($draft['full_name'] ?? ''));
        $phone = trim((string) ($draft['contact_number'] ?? ''));
        $email = trim((string) ($draft['email'] ?? ''));
        if ($fullName === '' || mb_strlen($fullName) > 120 || $phone === '' || mb_strlen($phone) > 20 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The assistant needs your name, valid contact number, and valid email before you can submit.']);
        }

        $db = db_connect();
        $vacancy = $db->table('job_openings')->where(['opening_id' => (int) $draftRow['opening_id'], 'is_open' => 1])->get()->getRowArray();
        if (! $vacancy) return $this->response->setStatusCode(409)->setJSON(['message' => 'This position is no longer open. Please check the current openings.']);
        $parts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $firstName = mb_substr((string) ($parts[0] ?? ''), 0, 60);
        $lastName = mb_substr((string) ($parts[1] ?? '(Not provided)'), 0, 60);
        $address = trim((string) ($draft['address'] ?? ''));
        $privateDirectory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'applications';
        if (! is_dir($privateDirectory) && ! mkdir($privateDirectory, 0700, true) && ! is_dir($privateDirectory)) {
            return $this->response->setStatusCode(500)->setJSON(['message' => 'Private application storage is unavailable.']);
        }
        $filename = bin2hex(random_bytes(24)) . '.' . $extension;
        try {
            $file->move($privateDirectory, $filename);
            $model = new ApplicantModel();
            $applicantId = $model->insert([
                'job_opening_id' => (int) $vacancy['opening_id'],
                'first_name' => $firstName,
                'last_name' => $lastName,
                'contact_no' => $phone,
                'email' => $email,
                'address' => $address !== '' ? mb_substr($address, 0, 255) : null,
                'resume_path' => $filename,
                'message' => mb_substr((string) ($draft['career_objective'] ?? ''), 0, 2000),
            ], true);
            if (! $applicantId) throw new \RuntimeException('Application could not be saved.');
            if (! empty($draftRow['generated_resume_path'])) {
                $generatedPath = WRITEPATH . 'generated-resumes' . DIRECTORY_SEPARATOR . basename($draftRow['generated_resume_path']);
                if (is_file($generatedPath)) @unlink($generatedPath);
            }
            $conversation = $db->table('chat_conversations')->select('visitor_id')->where('conversation_id', $conversationId)->get()->getRowArray();
            $db->table('chat_messages')->where('conversation_id', $conversationId)->delete();
            $db->table('chat_conversations')->where('conversation_id', $conversationId)->delete();
            if ($conversation) {
                $visitorId = (int) $conversation['visitor_id'];
                if ($db->table('chat_conversations')->where('visitor_id', $visitorId)->countAllResults() === 0) {
                    $db->table('chat_visitors')->where('visitor_id', $visitorId)->delete();
                }
            }
            $db->table('chat_resume_drafts')->where('conversation_id', $conversationId)->delete();
            session()->remove('chat_visitor_token');
            session()->remove('chat_conversation_id');
            return $this->response->setStatusCode(201)->setJSON(['message' => 'Application submitted successfully. The store team will review it.', 'application_id' => $applicantId]);
        } catch (Throwable $e) {
            if (is_file($privateDirectory . DIRECTORY_SEPARATOR . $filename)) @unlink($privateDirectory . DIRECTORY_SEPARATOR . $filename);
            log_message('error', 'Application submission failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'We could not save your application. Please try again.']);
        }
    }

    public function updateStatus(int $applicantId): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?? [];
        $status = trim((string) ($payload['status'] ?? ''));
        if (! in_array($status, self::STATUSES, true)) return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid application status.']);
        $model = new ApplicantModel();
        if (! $model->find($applicantId)) return $this->response->setStatusCode(404)->setJSON(['message' => 'Application not found.']);
        $model->update($applicantId, ['application_status' => $status]);
        return $this->response->setJSON(['message' => 'Application status updated.', 'status' => $status]);
    }

    public function download(int $applicantId)
    {
        $row = db_connect()->table('applicants')->select('resume_path')->where('applicant_id', $applicantId)->get()->getRowArray();
        if (! $row || empty($row['resume_path'])) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'applications' . DIRECTORY_SEPARATOR . basename($row['resume_path']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        return $this->response->download($path, null)->setFileName('applicant-' . $applicantId . '.' . pathinfo($path, PATHINFO_EXTENSION));
    }

    public function vacancies(): ResponseInterface
    {
        return $this->response->setJSON(db_connect()->table('job_openings')->orderBy('created_at', 'DESC')->get()->getResultArray());
    }

    public function saveVacancy(?int $openingId = null): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $title = trim((string) ($data['description'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a job title up to 255 characters.']);
        $record = [
            'description' => $title,
            'responsibilities' => trim((string) ($data['responsibilities'] ?? '')) ?: null,
            'qualifications' => trim((string) ($data['qualifications'] ?? '')) ?: null,
            'requirements' => trim((string) ($data['requirements'] ?? '')) ?: null,
            'employment_type' => trim((string) ($data['employment_type'] ?? '')) ?: null,
            'slots' => max(1, min(100, (int) ($data['slots'] ?? 1))),
            'is_open' => ! empty($data['is_open']) ? 1 : 0,
        ];
        $db = db_connect();
        if ($openingId) {
            if (! $db->table('job_openings')->where('opening_id', $openingId)->countAllResults()) return $this->response->setStatusCode(404)->setJSON(['message' => 'Vacancy not found.']);
            $db->table('job_openings')->where('opening_id', $openingId)->update($record);
        } else {
            $record['created_by'] = (int) session()->get('user_id');
            $db->table('job_openings')->insert($record);
            $openingId = (int) $db->insertID();
        }
        return $this->response->setJSON(['message' => 'Vacancy saved.', 'opening_id' => $openingId]);
    }
}
