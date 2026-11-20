<?php

namespace App\Controllers;

class ChatController extends BaseController
{
    /** Administrators may inspect persisted chat history; public demo chat remains UI-only. */
    public function history(int $conversationId)
    {
        return $this->response->setJSON(db_connect()->table('v_chat_history')
            ->where('conversation_id', $conversationId)->orderBy('sent_at')->get()->getResultArray());
    }
}
