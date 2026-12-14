<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class ErpSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('users')->insert([
            'name' => 'System Administrator',
            'email' => 'admin@construction.local',
            'password_hash' => password_hash('Admin@123', PASSWORD_DEFAULT),
            'role' => 'Admin',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->db->table('expense_categories')->insertBatch([
            ['name' => 'Labor', 'created_at' => $now],
            ['name' => 'Materials', 'created_at' => $now],
            ['name' => 'Fuel', 'created_at' => $now],
            ['name' => 'Equipment', 'created_at' => $now],
            ['name' => 'Transport', 'created_at' => $now],
        ]);

        $this->db->table('projects')->insert([
            'project_code' => 'PRJ-001',
            'name' => 'Sample Construction Project',
            'client' => 'Sample Client',
            'location' => 'Main Site',
            'start_date' => date('Y-m-d'),
            'expected_completion_date' => date('Y-m-d', strtotime('+12 months')),
            'budget' => 1000000,
            'estimated_cost' => 850000,
            'status' => 'active',
            'progress' => 15,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $projectId = $this->db->insertID();
        $this->db->table('sites')->insert([
            'project_id' => $projectId,
            'name' => 'Main Construction Site',
            'code' => 'SITE-001',
            'location' => 'Main Site',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->db->table('vendors')->insert([
            'name' => 'Sample Supplier',
            'contact_name' => 'Supplier Contact',
            'phone' => '0000000000',
            'email' => 'supplier@example.com',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
