<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCheckInsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'auto_increment' => true,
            ],
            'e_ticket_id' => [
                'type' => 'BIGINT',
            ],
            'officer_id' => [
                'type' => 'BIGINT',
            ],
            'checkin_time' => [
                'type' => 'DATETIME',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'success',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('e_ticket_id');
        $this->forge->addKey('officer_id');
        $this->forge->addKey('checkin_time');
        $this->forge->addForeignKey('e_ticket_id', 'e_tickets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('officer_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('check_ins', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('check_ins', true);
    }
}
