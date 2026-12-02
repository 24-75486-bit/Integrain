<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAssistantApplicationSupport extends Migration
{
    public function up()
    {
        $this->forge->addColumn('job_openings', [
            'responsibilities' => ['type' => 'TEXT', 'null' => true, 'after' => 'description'],
            'qualifications' => ['type' => 'TEXT', 'null' => true, 'after' => 'responsibilities'],
            'requirements' => ['type' => 'TEXT', 'null' => true, 'after' => 'qualifications'],
            'employment_type' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'after' => 'requirements'],
        ]);

        $this->db->query("ALTER TABLE applicants MODIFY application_status ENUM('Pending','Under Review','Accepted','For Revision','Approved','Rejected') NOT NULL DEFAULT 'Pending'");

        $this->forge->addField([
            'conversation_id' => ['type' => 'INT', 'unsigned' => true],
            'opening_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'draft_json' => ['type' => 'LONGTEXT', 'null' => true],
            'generated_resume_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'expires_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('conversation_id', true);
        $this->forge->addKey('expires_at');
        $this->forge->createTable('chat_resume_drafts', true);
    }

    public function down()
    {
        $this->forge->dropTable('chat_resume_drafts', true);
        $this->db->query("UPDATE applicants SET application_status = CASE application_status WHEN 'Under Review' THEN 'Pending' WHEN 'Accepted' THEN 'Approved' ELSE application_status END");
        $this->db->query("ALTER TABLE applicants MODIFY application_status ENUM('Pending','For Revision','Approved','Rejected') NOT NULL DEFAULT 'Pending'");
        $this->forge->dropColumn('job_openings', ['responsibilities', 'qualifications', 'requirements', 'employment_type']);
    }
}
