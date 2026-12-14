<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventOfficersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'event_id' => [
                'type' => 'BIGINT',
            ],
            'officer_id' => [
                'type' => 'BIGINT',
            ],
            'assigned_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['event_id', 'officer_id']);
        $this->forge->addKey('officer_id');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('event_officers', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('event_officers', true);
    }
}
