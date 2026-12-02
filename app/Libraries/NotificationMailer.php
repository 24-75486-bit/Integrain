<?php

namespace App\Libraries;

use RuntimeException;
use Throwable;

class NotificationMailer
{
    public static function queue(string $type, int $entityId, string $recipient, array $payload, ?string $idempotencyKey = null): int
    {
        $db = db_connect();
        $key = $idempotencyKey ?? hash('sha256', $type . ':' . $entityId . ':' . bin2hex(random_bytes(16)));
        $now = date('Y-m-d H:i:s');
        $db->table('email_notifications')->insert([
            'idempotency_key' => $key,
            'notification_type' => $type,
            'entity_id' => $entityId,
            'recipient' => $recipient,
            'status' => 'Pending',
            'encrypted_payload' => self::encrypt(json_encode($payload, JSON_THROW_ON_ERROR)),
            'attempts' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $db->insertID();
    }

    public static function deliver(int $notificationId): array
    {
        $db = db_connect();
        $db->transBegin();
        $row = $db->query('SELECT * FROM email_notifications WHERE notification_id = ? FOR UPDATE', [$notificationId])->getRowArray();
        if (! $row) { $db->transRollback(); return ['sent' => false, 'message' => 'Notification not found.']; }
        if ($row['status'] === 'Sent') { $db->transRollback(); return ['sent' => true, 'message' => 'Notification was already sent.']; }
        if ($row['status'] === 'Sending') { $db->transRollback(); return ['sent' => false, 'message' => 'This notification is already being sent.']; }
        $db->table('email_notifications')->where('notification_id', $notificationId)->update([
            'status' => 'Sending', 'attempts' => (int) $row['attempts'] + 1, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $db->transCommit();
        try {
            $payload = json_decode(self::decrypt((string) $row['encrypted_payload']), true);
            if (! is_array($payload)) return self::failed($row, 'Notification could not be prepared for delivery.');
            $email = service('email');
            $email->clear(true);
            $email->setTo($row['recipient']);
            $email->setSubject((string) ($payload['subject'] ?? 'Integrain Portal notification'));
            $email->setMessage((string) ($payload['message'] ?? ''));
            if (! $email->send(false)) {
                // SMTP debug output can contain sensitive transport details. Do not persist it.
                return self::failed($row, 'The configured mail service did not accept the message.');
            }
            $db->table('email_notifications')->where('notification_id', $notificationId)->update([
                'status' => 'Sent', 'encrypted_payload' => null, 'last_error' => null,
                'sent_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                'attempts' => (int) $row['attempts'] + 1,
            ]);
            return ['sent' => true, 'message' => 'Email sent successfully.'];
        } catch (Throwable $e) {
            log_message('error', 'Notification delivery failed for record {id}.', ['id' => $notificationId]);
            return self::failed($row, 'The configured mail service could not send the message.');
        }
    }

    private static function failed(array $row, string $message): array
    {
        db_connect()->table('email_notifications')->where('notification_id', $row['notification_id'])->update([
            'status' => 'Failed', 'last_error' => $message,
            'attempts' => (int) $row['attempts'] + 1, 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return ['sent' => false, 'message' => $message];
    }

    private static function secretKey(): string
    {
        $configured = trim((string) (getenv('encryption.key') ?: ''));
        if ($configured !== '') return hash('sha256', $configured, true);

        // A private writable key keeps retry payloads recoverable without storing passwords in clear text.
        $path = WRITEPATH . 'integrain-notification.key';
        if (! is_file($path)) {
            $handle = @fopen($path, 'x+b');
            if ($handle !== false) {
                fwrite($handle, random_bytes(32));
                fflush($handle);
                fclose($handle);
                @chmod($path, 0600);
            }
        }
        $key = @file_get_contents($path);
        if ($key === false || strlen($key) !== 32) throw new RuntimeException('Private notification encryption key is unavailable.');
        return $key;
    }

    private static function encrypt(string $value): string
    {
        $nonce = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($value, 'aes-256-gcm', self::secretKey(), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) throw new RuntimeException('Notification could not be protected for storage.');
        return base64_encode($nonce . $tag . $cipher);
    }

    private static function decrypt(string $value): string
    {
        $raw = base64_decode($value, true);
        if ($raw === false || strlen($raw) < 28) throw new RuntimeException('Stored notification is invalid.');
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::secretKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        if ($plain === false) throw new RuntimeException('Stored notification could not be decrypted.');
        return $plain;
    }
}
