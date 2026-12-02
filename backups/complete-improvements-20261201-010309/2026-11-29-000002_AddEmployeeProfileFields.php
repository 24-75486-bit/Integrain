<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeProfileFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'position_title' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true, 'after' => 'last_name'],
            'birth_date' => ['type' => 'DATE', 'null' => true, 'after' => 'date_hired'],
            'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'birth_date'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('employees', ['position_title', 'birth_date', 'photo_path']);
    }
}
