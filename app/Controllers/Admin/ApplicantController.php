<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\NotificationMailer;
use App\Models\Applicant\ApplicantModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class ApplicantController extends BaseController
{
    private const STATUSES = ['Pending', 'Under Review', 'Accepted', 'Rejected'];
    private const MAX_UPLOAD_BYTES = 5_242_880;

    public function index(): ResponseInterface
    {
        $builder = db_connect()->table('applicants a')
            ->select('a.applicant_id, a.first_name, a.last_name, a.contact_no, a.birth_date, a.email, a.address, a.message, a.application_status, a.date_applied, a.resume_path, j.description AS applied_for')
            ->join('job_openings j', 'j.opening_id = a.job_opening_id');
        $search = trim((string) $this->request->getGet('q'));
        if ($search !== '') $builder->groupStart()->like('a.first_name', $search)->orLike('a.last_name', $search)->orLike('a.email', $search)->orLike('j.description', $search)->groupEnd();
        $rows = $builder->orderBy('a.date_applied', 'DESC')->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['resume_url'] = empty($row['resume_path']) ? null : site_url('api/admin/applicants/' . $row['applicant_id'] . '/resume');
            unset($row['resume_path']);
            $failed = db_connect()->table('email_notifications')->select('notification_id')->where('notification_type', 'ApplicantDecision')->where('entity_id', (int) $row['applicant_id'])->where('status', 'Failed')->orderBy('notification_id', 'DESC')->get()->getRowArray();
            $row['failed_notification_id'] = $failed ? (int) $failed['notification_id'] : null;
        }
        return $this->response->setJSON($rows);
    }

    public function submitForm(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $phone = trim((string) ($data['phone'] ?? ''));
        $birthDate = trim((string) ($data['birth_date'] ?? ''));
        $openingId = filter_var($data['opening_id'] ?? null, FILTER_VALIDATE_INT);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
        $nameParts = preg_split('/\s+/', $fullName, 2) ?: [];

        if (count($nameParts) < 2 || mb_strlen($fullName) > 120 || mb_strlen($nameParts[0]) > 60 || mb_strlen($nameParts[1]) > 60
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100
            || ! preg_match('/^[0-9+(). -]{7,20}$/', $phone)
            || ! $date || $date->format('Y-m-d') !== $birthDate || $birthDate > date('Y-m-d')
            || ! $openingId || $openingId < 1) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Complete every required field with valid information.']);
        }

        $db = db_connect();
        $opening = $db->table('job_openings')->select('opening_id')->where([
            'opening_id' => $openingId,
            'is_open' => 1,
        ])->where('slots >', 0)->get()->getRowArray();
        if (! $opening) return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose an available position.']);

        try {
            $applicantId = (new ApplicantModel())->insert([
                'job_opening_id' => (int) $opening['opening_id'],
                'first_name' => $nameParts[0],
                'last_name' => $nameParts[1],
                'email' => $email,
                'contact_no' => $phone,
                'birth_date' => $birthDate,
            ], true);
            if (! $applicantId) throw new \RuntimeException('Application could not be saved.');
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Application submitted successfully. The store team will review it.',
                'application_id' => (int) $applicantId,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Homepage application submission failed: {exception}', ['exception' => $e::class]);
            return $this->response->setStatusCode(500)->setJSON(['message' => 'We could not save your application. Please try again.']);
        }
    }

    public function submit(): ResponseInterface
    {
        $file = $this->request->getFile('resume');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose a valid PDF, DOCX, or image resume file.']);
        }
        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'The resume must be 5 MB or smaller.']);
        }
        $extension = strtolower($file->getClientExtension());
        $mime = strtolower((string) $file->getMimeType());
        $mimeAllowed = $extension === 'pdf'
            ? $mime === 'application/pdf'
            : ($extension === 'docx'
                ? in_array($mime, ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip-compressed'], true)
                : (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) && str_starts_with($mime, 'image/')));
        if (! in_array($extension, ['pdf', 'docx', 'jpg', 'jpeg', 'png', 'webp'], true) || ! $mimeAllowed) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Upload a valid PDF, DOCX, or image resume.']);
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
        $db = db_connect();
        $db->transBegin();
        $applicant = $db->query('SELECT applicant_id, first_name, last_name, email, application_status FROM applicants WHERE applicant_id = ? FOR UPDATE', [$applicantId])->getRowArray();
        if (! $applicant) { $db->transRollback(); return $this->response->setStatusCode(404)->setJSON(['message' => 'Application not found.']); }
        $changed = $applicant['application_status'] !== $status;
        $decisionEmail = null;
        if ($changed) {
            $db->table('email_notifications')->where('notification_type', 'ApplicantDecision')->where('entity_id', $applicantId)->where('status', 'Failed')->update([
                'status' => 'Superseded', 'encrypted_payload' => null,
                'last_error' => 'Application status changed before this notification was retried.', 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $update = ['application_status' => $status];
            if (in_array($status, ['Accepted', 'Rejected'], true)) {
                $update['decided_by'] = (int) session()->get('user_id');
                $update['decided_at'] = date('Y-m-d H:i:s');
            }
            if (! $db->table('applicants')->where('applicant_id', $applicantId)->update($update)) {
                $db->transRollback();
                return $this->response->setStatusCode(500)->setJSON(['message' => 'Application status could not be updated.']);
            }
            if (in_array($status, ['Accepted', 'Rejected'], true)) {
                $name = trim($applicant['first_name'] . ' ' . $applicant['last_name']);
                $mailText = $status === 'Accepted'
                    ? "Dear {$name},\n\nCongratulations! Your application has been accepted. Thank you for your interest in Integrain.\n\nRegards,\nIntegrain Recruitment"
                    : "Dear {$name},\n\nThank you for your interest in Integrain. After careful consideration, we are unable to move forward with your application at this time. We appreciate the time you invested and wish you success in your job search.\n\nRegards,\nIntegrain Recruitment";
                $decisionEmail = [
                    'recipient' => $applicant['email'],
                    'subject' => 'Application update from Integrain', 'message' => $mailText,
                ];
            }
        }
        if (! $db->transStatus()) { $db->transRollback(); return $this->response->setStatusCode(500)->setJSON(['message' => 'Application status could not be updated.']); }
        $db->transCommit();
        $notificationId = null;
        $delivery = null;
        if ($decisionEmail !== null) {
            try {
                $notificationId = NotificationMailer::queue('ApplicantDecision', $applicantId, $decisionEmail['recipient'], [
                    'subject' => $decisionEmail['subject'], 'message' => $decisionEmail['message'],
                ]);
                $delivery = NotificationMailer::deliver($notificationId);
            } catch (Throwable $e) {
                log_message('error', 'Application status was saved, but its notification could not be queued ({exception}; code {code}).', [
                    'exception' => $e::class,
                    'code' => (string) $e->getCode(),
                ]);
                $delivery = ['sent' => false, 'message' => 'The status was saved, but the notification could not be queued.'];
            }
        }
        $message = ! $changed ? 'Application already has this status.' : 'Application status updated.';
        if ($delivery) $message .= $delivery['sent'] ? ' Applicant email sent.' : ' Applicant email could not be sent; you can retry it.';
        return $this->response->setJSON(['message' => $message, 'status' => $status, 'changed' => $changed, 'email_sent' => $delivery['sent'] ?? null, 'notification_id' => $notificationId]);
    }

    public function viewResume(int $applicantId)
    {
        $db = db_connect();
        $row = $db->table('applicants')->select('resume_path, application_status')->where('applicant_id', $applicantId)->get()->getRowArray();
        if (! $row || empty($row['resume_path'])) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        if (! in_array($row['application_status'], ['Accepted', 'Rejected', 'Under Review'], true)) {
            $db->table('applicants')->where('applicant_id', $applicantId)->where('application_status', 'Pending')->update(['application_status' => 'Under Review']);
        }
        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'applications' . DIRECTORY_SEPARATOR . basename($row['resume_path']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        if (isset($allowed[$extension]) && $mime === $allowed[$extension]) {
            return $this->response->setHeader('Content-Type', $mime)->setHeader('Content-Disposition', 'inline; filename="applicant-' . $applicantId . '.' . $extension . '"')->setHeader('X-Content-Type-Options', 'nosniff')->setHeader('Cache-Control', 'private, no-store')->setBody((string) file_get_contents($path));
        }
        if ($extension === 'docx') return $this->response->download($path, null)->setFileName('applicant-' . $applicantId . '.docx');
        return $this->response->setStatusCode(415)->setBody('This resume file type cannot be displayed.');
    }

    public function resendNotification(int $notificationId): ResponseInterface
    {
        $row = db_connect()->table('email_notifications')->where('notification_id', $notificationId)->where('status', 'Failed')->get()->getRowArray();
        if (! $row) return $this->response->setStatusCode(404)->setJSON(['message' => 'No failed notification is available to resend.']);
        $result = NotificationMailer::deliver($notificationId);
        return $this->response->setJSON(['message' => $result['sent'] ? 'Notification resent successfully.' : 'Notification could not be sent. Please check the mail configuration and retry.', 'email_sent' => $result['sent']]);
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
        if (isset($data['slots']) && (! ctype_digit((string) $data['slots']) || (int) $data['slots'] < 1 || (int) $data['slots'] > 100)) return $this->response->setStatusCode(422)->setJSON(['message' => 'Available slots must be between 1 and 100.']);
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
        try {
            if ($openingId) {
                if (! $db->table('job_openings')->where('opening_id', $openingId)->countAllResults()) return $this->response->setStatusCode(404)->setJSON(['message' => 'Vacancy not found.']);
                if (! $db->table('job_openings')->where('opening_id', $openingId)->update($record)) throw new \RuntimeException('Vacancy update failed.');
            } else {
                $record['created_by'] = (int) session()->get('user_id');
                if (! $db->table('job_openings')->insert($record)) throw new \RuntimeException('Vacancy insert failed.');
                $openingId = (int) $db->insertID();
                if (! $openingId) throw new \RuntimeException('Vacancy identifier was not returned.');
            }
        } catch (Throwable $e) {
            log_message('error', 'Job opening save failed.');
            return $this->response->setStatusCode(500)->setJSON(['message' => 'The job opening could not be saved. Please try again.']);
        }
        return $this->response->setJSON(['message' => 'Vacancy saved.', 'opening_id' => $openingId]);
    }
}
