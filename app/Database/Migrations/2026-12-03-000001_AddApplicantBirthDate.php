<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddApplicantBirthDate extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('birth_date', 'applicants')) {
            $this->forge->addColumn('applicants', [
                'birth_date' => ['type' => 'DATE', 'null' => true, 'after' => 'contact_no'],
            ]);
        }
    }

    public function down()
    {
        // Keep submitted applicant birth dates if this migration is rolled back.
    }
}
