<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RepairErpSubcategories extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('status', 'expense_categories')) {
            $this->forge->addColumn('expense_categories', [
                'status' => ['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
            ]);
        }

        if (!$this->db->tableExists('expense_subcategories')) {
            $this->forge->addField([
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                'category_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'name'=>['type'=>'VARCHAR','constraint'=>100],
                'status'=>['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
                'created_at'=>['type'=>'DATETIME','null'=>true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('expense_subcategories', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('expense_subcategories', true);
    }
}
