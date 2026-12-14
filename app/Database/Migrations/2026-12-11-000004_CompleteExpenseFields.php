<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteExpenseFields extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('title', 'expenses')) {
            $this->forge->addColumn('expenses', [
                'title' => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => ''],
            ]);
        }

        foreach ([
            'subcategory_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'vendor_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'subtotal' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'discount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'total_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'reference_number' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true],
        ] as $field => $definition) {
            if (!$this->db->fieldExists($field, 'expenses')) {
                $this->forge->addColumn('expenses', [$field => $definition]);
            }
        }

        if (!$this->db->fieldExists('vendor_id', 'expenses')) {
            $this->forge->addColumn('expenses', [
                'vendor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            ]);
            $this->forge->addForeignKey('vendor_id', 'vendors', 'id', 'CASCADE', 'SET NULL', 'fk_expenses_vendor_id');
        }

        $this->db->query(
            "UPDATE expenses
             SET title = LEFT(COALESCE(NULLIF(description, ''), 'Expense'), 150)
             WHERE title = ''"
        );
        $this->db->query('UPDATE expenses SET subtotal = amount, total_amount = amount + tax - discount');
    }

    public function down(): void
    {
        if ($this->db->fieldExists('vendor_id', 'expenses')) {
            $this->forge->dropForeignKey('expenses', 'fk_expenses_vendor_id');
            $this->forge->dropColumn('expenses', 'vendor_id');
        }

        if ($this->db->fieldExists('title', 'expenses')) {
            $this->forge->dropColumn('expenses', 'title');
        }
    }
}
