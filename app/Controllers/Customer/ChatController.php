<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Libraries\PythonAssistantClient;
use App\Models\Product\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class ChatController extends BaseController
{
    public function message(): ResponseInterface
    {
        $payload = $this->request->getJSON(true) ?? [];
        $message = trim((string) ($payload['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 2000) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Enter a message of up to 2,000 characters.']);
        }

        $last = (int) session()->get('chat_last_message_at');
        if ($last && time() - $last < 1) {
            return $this->response->setStatusCode(429)->setJSON(['message' => 'Please wait a moment before sending another message.']);
        }
        session()->set('chat_last_message_at', time());

        try {
            $db = db_connect();
            $conversationId = $this->conversationId($db);
            $historyRows = $db->table('chat_messages')->where('conversation_id', $conversationId)->orderBy('message_id', 'DESC')->limit(16)->get()->getResultArray();
            $historyRows = array_reverse($historyRows);
            $history = array_map(static fn (array $row): array => [
                'role' => $row['sender'] === 'Visitor' ? 'user' : 'assistant',
                'content' => $row['message_text'],
            ], $historyRows);

            $products = (new ProductModel())->catalogue();
            $vacancies = $db->table('job_openings')->select('opening_id, description AS title, description, responsibilities, qualifications, requirements, employment_type, slots')->where('is_open', 1)->where('slots >', 0)->orderBy('opening_id')->get()->getResultArray();
            $settings = $db->table('store_settings')->whereIn('setting_key', ['store_name', 'address', 'contact_no', 'store_hours'])->get()->getResultArray();
            $storeInfo = array_column($settings, 'setting_value', 'setting_key');
            $row = $db->table('chat_resume_drafts')->where('conversation_id', $conversationId)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
            $draftRecord = $row ? json_decode((string) $row['draft_json'], true) : [];
            $draftRecord = is_array($draftRecord) ? $draftRecord : [];
            $draft = $draftRecord['draft'] ?? [];
            $stage = (string) ($draftRecord['stage'] ?? 'idle');

            $result = (new PythonAssistantClient())->post('/api/chat', [
                'message' => $message,
                'history' => $history,
                'draft' => (object) $draft,
                'resume_stage' => $stage,
                'context' => ['products' => $products, 'vacancies' => $vacancies, 'store' => $storeInfo],
            ]);

            $answer = trim((string) ($result['answer'] ?? 'Sorry, I could not prepare a response. Please try again.'));
            $nextDraft = is_array($result['draft'] ?? null) ? $result['draft'] : $draft;
            $nextStage = (string) ($result['resume_stage'] ?? $stage);
            $openingId = $result['selected_opening_id'] ?? $nextDraft['opening_id'] ?? $draftRecord['opening_id'] ?? null;
            if ($openingId !== null && ! in_array((int) $openingId, array_map(static fn ($job): int => (int) $job['opening_id'], $vacancies), true)) {
                $openingId = null;
                unset($nextDraft['opening_id']);
            }

            $downloadUrl = null;
            if (! empty($result['resume_confirmed'])) {
                if (empty($nextDraft['full_name']) || empty($nextDraft['contact_number']) || empty($nextDraft['email']) || ! filter_var($nextDraft['email'], FILTER_VALIDATE_EMAIL) || ! $openingId) {
                    $answer = 'Before I generate the resume, please provide your full name, contact number, email address, and choose an available position.';
                    $nextStage = 'personal';
                } else {
                    $bytes = (new PythonAssistantClient())->generateResume($nextDraft);
                    if (! str_starts_with($bytes, "PK\x03\x04")) {
                        throw new RuntimeException('The generated resume was not a valid Word document.');
                    }
                    $directory = WRITEPATH . 'generated-resumes';
                    if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
                        throw new RuntimeException('Unable to prepare private resume storage.');
                    }
                    $filename = bin2hex(random_bytes(24)) . '.docx';
                    if (file_put_contents($directory . DIRECTORY_SEPARATOR . $filename, $bytes, LOCK_EX) === false) {
                        throw new RuntimeException('Unable to save generated resume.');
                    }
                    $db->table('chat_resume_drafts')->where('conversation_id', $conversationId)->delete();
                    $db->table('chat_resume_drafts')->insert([
                        'conversation_id' => $conversationId,
                        'opening_id' => (int) $openingId,
                        'draft_json' => json_encode(['draft' => $nextDraft, 'stage' => 'ready'], JSON_UNESCAPED_UNICODE),
                        'generated_resume_path' => $filename,
                        'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                    $answer = 'Your editable Word resume is ready. Download it to review and edit it. When you are ready, use the separate Submit Resume button to send your final file.';
                    $nextStage = 'ready';
                    $downloadUrl = site_url('api/chat/resume/download');
                }
            } else {
                $db->table('chat_resume_drafts')->replace([
                    'conversation_id' => $conversationId,
                    'opening_id' => $openingId ? (int) $openingId : null,
                    'draft_json' => json_encode(['draft' => $nextDraft, 'stage' => $nextStage], JSON_UNESCAPED_UNICODE),
                    'generated_resume_path' => $row['generated_resume_path'] ?? null,
                    'expires_at' => date('Y-m-d H:i:s', time() + 86400),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $resumeStages = ['personal', 'objective', 'education', 'experience', 'skills', 'extras', 'confirm', 'ready'];
            $containsResumeDetails = in_array($stage, $resumeStages, true) || in_array($nextStage, $resumeStages, true);
            $db->table('chat_messages')->insertBatch([
                ['conversation_id' => $conversationId, 'sender' => 'Visitor', 'message_text' => $containsResumeDetails ? '[Resume information provided]' : $message],
                ['conversation_id' => $conversationId, 'sender' => 'Chatbot', 'message_text' => $containsResumeDetails ? '[Resume guidance provided; applicant details are kept in the private draft.]' : $answer],
            ]);
            return $this->response->setJSON(['answer' => $answer, 'resume_ready' => $nextStage === 'ready', 'download_url' => $downloadUrl, 'selected_opening_id' => $openingId]);
        } catch (Throwable $e) {
            log_message('error', 'Customer assistant request failed: {message}', ['message' => $e->getMessage()]);
            return $this->response->setStatusCode(503)->setJSON(['message' => $e instanceof RuntimeException ? $e->getMessage() : 'The assistant is temporarily unavailable. Please try again.']);
        }
    }

    public function downloadResume()
    {
        $conversationId = (int) session()->get('chat_conversation_id');
        if (! $conversationId) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        $row = db_connect()->table('chat_resume_drafts')->where('conversation_id', $conversationId)->where('expires_at >', date('Y-m-d H:i:s'))->get()->getRowArray();
        if (! $row || empty($row['generated_resume_path'])) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        $path = WRITEPATH . 'generated-resumes' . DIRECTORY_SEPARATOR . basename($row['generated_resume_path']);
        if (! is_file($path)) return $this->response->setStatusCode(404)->setBody('Resume not found.');
        return $this->response->download($path, null)->setFileName('integrain-resume.docx');
    }

    /** Administrators may inspect persisted chat history. */
    public function history(int $conversationId)
    {
        return $this->response->setJSON(db_connect()->table('v_chat_history')->where('conversation_id', $conversationId)->orderBy('sent_at')->get()->getResultArray());
    }

    private function conversationId($db): int
    {
        $expired = $db->table('chat_resume_drafts')->select('generated_resume_path')->where('expires_at <=', date('Y-m-d H:i:s'))->limit(50)->get()->getResultArray();
        foreach ($expired as $item) {
            if (! empty($item['generated_resume_path'])) {
                $expiredPath = WRITEPATH . 'generated-resumes' . DIRECTORY_SEPARATOR . basename($item['generated_resume_path']);
                if (is_file($expiredPath)) @unlink($expiredPath);
            }
        }
        $db->table('chat_resume_drafts')->where('expires_at <=', date('Y-m-d H:i:s'))->delete();
        $visitorToken = session()->get('chat_visitor_token');
        if (! is_string($visitorToken) || strlen($visitorToken) < 32) {
            $visitorToken = bin2hex(random_bytes(32));
            session()->set('chat_visitor_token', $visitorToken);
        }
        $hash = hash('sha256', $visitorToken);
        $visitor = $db->table('chat_visitors')->where('token_hash', $hash)->get()->getRowArray();
        if (! $visitor) {
            $db->table('chat_visitors')->insert(['token_hash' => $hash]);
            $visitorId = (int) $db->insertID();
        } else {
            $visitorId = (int) $visitor['visitor_id'];
            $db->table('chat_visitors')->where('visitor_id', $visitorId)->update(['last_seen' => date('Y-m-d H:i:s')]);
        }
        $conversationId = (int) session()->get('chat_conversation_id');
        if ($conversationId && $db->table('chat_conversations')->where(['conversation_id' => $conversationId, 'visitor_id' => $visitorId])->countAllResults() > 0) return $conversationId;
        $db->table('chat_conversations')->insert(['visitor_id' => $visitorId]);
        $conversationId = (int) $db->insertID();
        session()->set('chat_conversation_id', $conversationId);
        return $conversationId;
    }
}
