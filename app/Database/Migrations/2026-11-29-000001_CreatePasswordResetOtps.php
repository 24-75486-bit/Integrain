<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePasswordResetOtps extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'constraint' => 11],
            'otp_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'expires_at' => ['type' => 'DATETIME'],
            'last_sent_at' => ['type' => 'DATETIME'],
            'window_started_at' => ['type' => 'DATETIME'],
            'request_count' => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 1],
            'attempt_count' => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->addForeignKey('user_id', 'users', 'user_id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('password_reset_otps', true);
    }

    public function down()
    {
        $this->forge->dropTable('password_reset_otps', true);
    }
}
