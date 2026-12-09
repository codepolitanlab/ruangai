<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddColumnWebinarExpectationToScholarship extends Migration
{
    public function up()
    {
        $this->forge->addColumn('scholarship_participants', [
            'webinar_expectation' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'last_project',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('scholarship_participants', ['webinar_expectation']);
    }
}
