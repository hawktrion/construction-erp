<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ProjectSiteManagement extends Migration
{
    public function up(): void
    {
        $projectColumns = [
            'contact_person' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true,'after'=>'client_id'],
            'contact_number' => ['type'=>'VARCHAR','constraint'=>30,'null'=>true,'after'=>'contact_person'],
            'email' => ['type'=>'VARCHAR','constraint'=>150,'null'=>true,'after'=>'contact_number'],
            'address' => ['type'=>'TEXT','null'=>true,'after'=>'location'],
            'city' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true,'after'=>'address'],
            'state' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true,'after'=>'city'],
            'pin_code' => ['type'=>'VARCHAR','constraint'=>20,'null'=>true,'after'=>'state'],
            'priority' => ['type'=>'ENUM','constraint'=>['low','medium','high','critical'],'default'=>'medium','after'=>'project_manager_id'],
            'notes' => ['type'=>'TEXT','null'=>true,'after'=>'priority'],
            'created_by' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'after'=>'notes'],
            'updated_by' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true,'after'=>'created_by'],
            'deleted_at' => ['type'=>'DATETIME','null'=>true,'after'=>'updated_at'],
        ];
        foreach ($projectColumns as $name => $field) {
            if (!$this->db->fieldExists($name, 'projects')) {
                $this->forge->addColumn('projects', [$name => $field]);
            }
        }

        $siteColumns = [
            'site_code' => ['type'=>'VARCHAR','constraint'=>30,'null'=>true,'after'=>'code'],
            'address' => ['type'=>'TEXT','null'=>true],
            'city' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'state' => ['type'=>'VARCHAR','constraint'=>100,'null'=>true],
            'pin_code' => ['type'=>'VARCHAR','constraint'=>20,'null'=>true],
            'actual_completion_date' => ['type'=>'DATE','null'=>true],
            'priority' => ['type'=>'ENUM','constraint'=>['low','medium','high','critical'],'default'=>'medium'],
            'notes' => ['type'=>'TEXT','null'=>true],
            'created_by' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'updated_by' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'deleted_at' => ['type'=>'DATETIME','null'=>true],
        ];
        foreach ($siteColumns as $name => $field) {
            if (!$this->db->fieldExists($name, 'sites')) {
                $this->forge->addColumn('sites', [$name => $field]);
            }
        }

        $this->createProjectUsers();
        $this->createSiteUsers();
        $this->createDocuments();
        $this->createPhotos();
        $this->createActivities();
        $this->createStatusHistory();
        $this->createMilestones();

        if (!$this->db->query("SHOW INDEX FROM sites WHERE Key_name = 'unique_project_site_code'")->getNumRows()) {
            $this->db->query("CREATE UNIQUE INDEX unique_project_site_code ON sites(project_id, code)");
        }
        $projectCodeIndex = $this->db->query("SHOW INDEX FROM projects WHERE Column_name = 'project_code'")->getNumRows();
        if (!$projectCodeIndex) {
            $this->db->query("CREATE UNIQUE INDEX unique_project_code ON projects(project_code)");
        }
    }

    private function createProjectUsers(): void
    {
        if ($this->db->tableExists('project_users')) return;
        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'project_role'=>['type'=>'VARCHAR','constraint'=>100],
            'assignment_date'=>['type'=>'DATE'],
            'assignment_end_date'=>['type'=>'DATE','null'=>true],
            'assignment_status'=>['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
            'notes'=>['type'=>'TEXT','null'=>true],
            'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
            'updated_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['project_id','user_id','assignment_status']);
        $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('user_id','users','id','RESTRICT','CASCADE');
        $this->forge->createTable('project_users');
    }

    private function createSiteUsers(): void
    {
        if ($this->db->tableExists('site_users')) return;
        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'site_role'=>['type'=>'VARCHAR','constraint'=>100],
            'assignment_date'=>['type'=>'DATE'],
            'assignment_end_date'=>['type'=>'DATE','null'=>true],
            'assignment_status'=>['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
            'notes'=>['type'=>'TEXT','null'=>true],
            'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'created_at'=>['type'=>'DATETIME','null'=>true],
            'updated_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['site_id','user_id','assignment_status']);
        $this->forge->addForeignKey('site_id','sites','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('project_id','projects','id','RESTRICT','CASCADE');
        $this->forge->addForeignKey('user_id','users','id','RESTRICT','CASCADE');
        $this->forge->createTable('site_users');
    }

    private function createDocuments(): void
    {
        if (!$this->db->tableExists('project_documents')) {
            $this->forge->addField([
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'document_category'=>['type'=>'VARCHAR','constraint'=>100],
                'document_name'=>['type'=>'VARCHAR','constraint'=>255],
                'file_path'=>['type'=>'VARCHAR','constraint'=>255],
                'file_type'=>['type'=>'VARCHAR','constraint'=>100,'null'=>true],
                'file_size'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'description'=>['type'=>'TEXT','null'=>true],
                'uploaded_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'uploaded_at'=>['type'=>'DATETIME','null'=>true],
                'deleted_at'=>['type'=>'DATETIME','null'=>true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
            $this->forge->addForeignKey('site_id','sites','id','CASCADE','CASCADE');
            $this->forge->createTable('project_documents');
        }
        if (!$this->db->tableExists('site_documents')) {
            $this->forge->addField([
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'document_category'=>['type'=>'VARCHAR','constraint'=>100],
                'document_name'=>['type'=>'VARCHAR','constraint'=>255],
                'file_path'=>['type'=>'VARCHAR','constraint'=>255],
                'file_type'=>['type'=>'VARCHAR','constraint'=>100,'null'=>true],
                'file_size'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'description'=>['type'=>'TEXT','null'=>true],
                'uploaded_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'uploaded_at'=>['type'=>'DATETIME','null'=>true],
                'deleted_at'=>['type'=>'DATETIME','null'=>true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
            $this->forge->addForeignKey('site_id','sites','id','CASCADE','CASCADE');
            $this->forge->createTable('site_documents');
        }
    }

    private function createPhotos(): void
    {
        if ($this->db->tableExists('site_photos')) return;
        $this->forge->addField([
            'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
            'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'site_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
            'photo_name'=>['type'=>'VARCHAR','constraint'=>255],
            'file_path'=>['type'=>'VARCHAR','constraint'=>255],
            'description'=>['type'=>'TEXT','null'=>true],
            'uploaded_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'uploaded_at'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
        $this->forge->addForeignKey('site_id','sites','id','CASCADE','CASCADE');
        $this->forge->createTable('site_photos');
    }

    private function createActivities(): void
    {
        foreach (['project_activities'=>'project_id','site_activities'=>'site_id'] as $table=>$scope) {
            if ($this->db->tableExists($table)) continue;
            $fields = [
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                $scope=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'activity_type'=>['type'=>'VARCHAR','constraint'=>100],
                'description'=>['type'=>'TEXT'],
                'performed_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'created_at'=>['type'=>'DATETIME','null'=>true],
            ];
            if ($table === 'project_activities') $fields['project_id']['constraint'] = 11;
            $this->forge->addField($fields);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey($scope, $table === 'project_activities' ? 'projects' : 'sites', 'id','CASCADE','CASCADE');
            $this->forge->createTable($table);
        }
    }

    private function createStatusHistory(): void
    {
        foreach (['project_status_history'=>'project_id','site_status_history'=>'site_id'] as $table=>$scope) {
            if ($this->db->tableExists($table)) continue;
            $fields = [
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                $scope=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'old_status'=>['type'=>'VARCHAR','constraint'=>30,'null'=>true],
                'new_status'=>['type'=>'VARCHAR','constraint'=>30],
                'remarks'=>['type'=>'TEXT','null'=>true],
                'changed_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'changed_at'=>['type'=>'DATETIME','null'=>true],
            ];
            $this->forge->addField($fields);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey($scope, $table === 'project_status_history' ? 'projects' : 'sites','id','CASCADE','CASCADE');
            $this->forge->createTable($table);
        }
    }

    private function createMilestones(): void
    {
        foreach (['project_milestones'=>'project_id','site_milestones'=>'site_id'] as $table=>$scope) {
            if ($this->db->tableExists($table)) continue;
            $fields = [
                'id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'auto_increment'=>true],
                'project_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true],
                'title'=>['type'=>'VARCHAR','constraint'=>255],
                'description'=>['type'=>'TEXT','null'=>true],
                'start_date'=>['type'=>'DATE'],
                'end_date'=>['type'=>'DATE','null'=>true],
                'status'=>['type'=>'ENUM','constraint'=>['pending','in_progress','completed','delayed'],'default'=>'pending'],
                'priority'=>['type'=>'ENUM','constraint'=>['low','medium','high','critical'],'default'=>'medium'],
                'responsible_user_id'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'created_by'=>['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
                'created_at'=>['type'=>'DATETIME','null'=>true],
                'updated_at'=>['type'=>'DATETIME','null'=>true],
            ];
            if ($table === 'site_milestones') {
                $fields['site_id'] = ['type'=>'INT','constraint'=>11,'unsigned'=>true,'after'=>'project_id'];
            }
            $this->forge->addField($fields);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey('project_id','projects','id','CASCADE','CASCADE');
            if ($table === 'site_milestones') $this->forge->addForeignKey('site_id','sites','id','CASCADE','CASCADE');
            $this->forge->createTable($table);
        }
    }

    public function down(): void
    {
        foreach (['project_milestones','site_milestones','project_status_history','site_status_history','project_activities','site_activities','site_photos','site_documents','project_documents','site_users','project_users'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
