<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeExitAndNotificationTracking extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('resigned_date', 'employees')) {
            $this->forge->addColumn('employees', [
                'resigned_date' => ['type' => 'DATE', 'null' => true, 'after' => 'employment_status'],
            ]);
        }

        if (! $this->db->tableExists('email_notifications')) {
            $this->forge->addField([
                'notification_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'idempotency_key' => ['type' => 'VARCHAR', 'constraint' => 64],
                'notification_type' => ['type' => 'VARCHAR', 'constraint' => 40],
                'entity_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'recipient' => ['type' => 'VARCHAR', 'constraint' => 100],
                'status' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'Pending'],
                'encrypted_payload' => ['type' => 'MEDIUMTEXT', 'null' => true],
                'attempts' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
                'last_error' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => false],
                'updated_at' => ['type' => 'DATETIME', 'null' => false],
                'sent_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('notification_id', true);
            $this->forge->addUniqueKey('idempotency_key', 'uq_email_notification_idempotency');
            $this->forge->addKey(['notification_type', 'entity_id', 'status'], false, false, 'idx_email_notification_entity');
            $this->forge->createTable('email_notifications', true);
        }
    }

    public function down()
    {
        // Keep delivery records and employee exit dates as historical data.
        // This migration is intentionally forward-only to avoid destructive rollback.
    }
}
