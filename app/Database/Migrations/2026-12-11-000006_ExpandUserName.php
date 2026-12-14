<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandUserName extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('users') || !$this->db->fieldExists('name', 'users')) {
            return;
        }

        $this->forge->modifyColumn('users', [
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
                'null' => false,
            ],
        ]);
    }

    public function down(): void
    {
        if (!$this->db->tableExists('users') || !$this->db->fieldExists('name', 'users')) {
            return;
        }

        $this->forge->modifyColumn('users', [
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => false,
            ],
        ]);
    }
}
