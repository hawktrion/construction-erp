<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ProjectSiteStatusEnums extends Migration
{
    public function up(): void
    {
        $this->db->query("ALTER TABLE sites MODIFY status ENUM('planned','active','on_hold','completed','inactive') NOT NULL DEFAULT 'planned'");
    }

    public function down(): void
    {
        $this->db->query("ALTER TABLE sites MODIFY status ENUM('planned','active','on_hold','completed') NOT NULL DEFAULT 'planned'");
    }
}
