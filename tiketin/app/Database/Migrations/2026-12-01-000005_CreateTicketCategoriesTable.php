<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketCategoriesTable extends Migration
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
            'ticket_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'price' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0,
            ],
            'quota' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'reserved_qty' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'sold_qty' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'max_per_order' => [
                'type'    => 'INT',
                'default' => 5,
            ],
            'sale_start' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'sale_end' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'active',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('event_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ticket_categories', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('ticket_categories', true);
    }
}
