<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExtendErpSchema extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('clients') && $this->db->fieldExists('client_id', 'projects')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'name' => ['type'=>'VARCHAR','constraint'=>150],
            'contact_person' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'phone' => ['type'=>'VARCHAR','constraint'=>30,'null'=>true],
            'email' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'billing_address' => ['type'=>'TEXT','null'=>true],
            'site_address' => ['type'=>'TEXT','null'=>true],
            'gst_number' => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'notes' => ['type'=>'TEXT','null'=>true],
            'created_at' => ['type'=>'DATETIME','null'=>true],
            'updated_at' => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('clients', true);

        $this->forge->addColumn('projects', [
            'client_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'after'=>'project_code'],
            'description' => ['type'=>'TEXT','null'=>true,'after'=>'location'],
            'contract_amount' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0,'after'=>'budget'],
            'actual_completion_date' => ['type'=>'DATE','null'=>true,'after'=>'expected_completion_date'],
            'project_manager_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'after'=>'actual_completion_date'],
        ]);
        $this->forge->addColumn('sites', [
            'address' => ['type'=>'TEXT','null'=>true,'after'=>'location'],
            'contact_person' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true,'after'=>'address'],
            'contact_number' => ['type'=>'VARCHAR','constraint'=>30,'null'=>true,'after'=>'contact_person'],
            'site_engineer_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'site_supervisor_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'start_date' => ['type'=>'DATE','null'=>true],
            'expected_completion_date' => ['type'=>'DATE','null'=>true],
            'description' => ['type'=>'TEXT','null'=>true],
            'budget' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
        ]);

        $this->forge->addColumn('vendors', [
            'gst_number' => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'bank_details' => ['type'=>'TEXT','null'=>true],
            'category' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'notes' => ['type'=>'TEXT','null'=>true],
        ]);

        $this->forge->addColumn('expenses', [
            'subcategory_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'vendor_name' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'subtotal' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'discount' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'total_amount' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'reference_number' => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'notes' => ['type'=>'TEXT','null'=>true],
        ]);

        $this->forge->addColumn('bills', [
            'reference_number' => ['type'=>'VARCHAR','constraint'=>50,'null'=>true],
            'category' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'subtotal' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'other_charges' => ['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'approval_status' => ['type'=>'ENUM','constraint'=>['draft','pending','approved','rejected'],'default'=>'draft'],
            'notes' => ['type'=>'TEXT','null'=>true],
        ]);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'bill_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'description'=>['type'=>'VARCHAR','constraint'=>255],
            'quantity'=>['type'=>'DECIMAL','constraint'=>'12,3','default'=>1],
            'unit'=>['type'=>'VARCHAR','constraint'=>30,'null'=>true],
            'rate'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'discount'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'tax'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'line_total'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'sort_order'=>['type'=>'SMALLINT','constraint'=>5,'unsigned'=>true,'default'=>0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bill_id','bills','id','CASCADE','CASCADE');
        $this->forge->createTable('bill_items', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'name'=>['type'=>'VARCHAR','constraint'=>100],
            'slug'=>['type'=>'VARCHAR','constraint'=>100],
            'description'=>['type'=>'TEXT','null'=>true],
            'status'=>['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
            'created_at'=>['type'=>'DATETIME','null'=>true],
            'updated_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('roles', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'module'=>['type'=>'VARCHAR','constraint'=>100],
            'action'=>['type'=>'VARCHAR','constraint'=>100],
            'description'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['module','action']);
        $this->forge->createTable('permissions', true);

        $this->forge->addField([
            'role_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'permission_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
        ]);
        $this->forge->addKey(['role_id','permission_id'], true);
        $this->forge->addForeignKey('role_id','roles','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('permission_id','permissions','id','CASCADE','CASCADE');
        $this->forge->createTable('role_permissions', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'role_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id','users','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('role_id','roles','id','CASCADE','CASCADE');
        $this->forge->createTable('user_roles', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('user_id','users','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
        $this->forge->createTable('user_project_assignments', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'payment_reference'=>['type'=>'VARCHAR','constraint'=>50],
            'payment_type'=>['type'=>'ENUM','constraint'=>['bill','expense','vendor_advance','project_advance','other'],'default'=>'other'],
            'payment_date'=>['type'=>'DATE'],
            'bill_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'expense_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'payee'=>['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'amount'=>['type'=>'DECIMAL','constraint'=>'15,2'],
            'payment_method'=>['type'=>'VARCHAR','constraint'=>50],
            'bank_account'=>['type'=>'VARCHAR','constraint'=>150,'null'=>true],
            'transaction_reference'=>['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'attachment'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'remarks'=>['type'=>'TEXT','null'=>true],
            'status'=>['type'=>'ENUM','constraint'=>['active','reversed'],'default'=>'active'],
            'reversed_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'reversed_at'=>['type'=>'DATETIME','null'=>true],
            'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('payment_reference');
        $this->forge->createTable('payments', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'advance_reference'=>['type'=>'VARCHAR','constraint'=>50],
            'advance_type'=>['type'=>'ENUM','constraint'=>['vendor','project'],'default'=>'vendor'],
            'advance_date'=>['type'=>'DATE'],
            'vendor_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'amount'=>['type'=>'DECIMAL','constraint'=>'15,2'],
            'remaining_amount'=>['type'=>'DECIMAL','constraint'=>'15,2'],
            'payment_method'=>['type'=>'VARCHAR','constraint'=>50],
            'reference_number'=>['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'notes'=>['type'=>'TEXT','null'=>true],
            'attachment'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('advance_reference');
        $this->forge->createTable('advances', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'advance_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'bill_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'amount'=>['type'=>'DECIMAL','constraint'=>'15,2'],
            'adjusted_at'=>['type'=>'DATETIME','null'=>true],
            'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('advance_id','advances','id','RESTRICT','CASCADE');
        $this->forge->addForeignKey('bill_id','bills','id','RESTRICT','CASCADE');
        $this->forge->createTable('advance_adjustments', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'previous_budget'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'new_budget'=>['type'=>'DECIMAL','constraint'=>'15,2','default'=>0],
            'reason'=>['type'=>'TEXT','null'=>true],
            'changed_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('budget_revisions', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'setting_key'=>['type'=>'VARCHAR','constraint'=>100],
            'setting_value'=>['type'=>'TEXT','null'=>true],
            'setting_group'=>['type'=>'VARCHAR','constraint'=>50,'default'=>'general'],
            'updated_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('settings', true);

        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'title'=>['type'=>'VARCHAR','constraint'=>150],
            'message'=>['type'=>'TEXT'],
            'link'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'is_read'=>['type'=>'TINYINT','constraint'=>1,'unsigned'=>true,'default'=>0],
            'created_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('notifications', true);

        $this->forge->addColumn('expense_categories', [
            'status' => ['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
        ]);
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

    public function down(): void
    {
        foreach ([
            'expense_subcategories','notifications','settings','budget_revisions','advance_adjustments','advances','payments','user_project_assignments','user_roles','role_permissions','permissions','roles','bill_items','clients'
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
