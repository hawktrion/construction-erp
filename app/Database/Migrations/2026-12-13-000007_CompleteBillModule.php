<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteBillModule extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('client_id', 'bills')) {
            $this->forge->addColumn('bills', [
                'client_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'vendor_id'],
            ]);
            $this->db->query(
                'ALTER TABLE bills ADD CONSTRAINT fk_bills_client FOREIGN KEY (client_id) REFERENCES clients (id) ON UPDATE CASCADE ON DELETE SET NULL'
            );
        }

        if ($this->db->fieldExists('vendor_id', 'bills')) {
            $this->forge->modifyColumn('bills', [
                'vendor_id' => ['name' => 'vendor_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            ]);
        }

        $billFields = [
            'paid_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'total'],
            'discount_type' => ['type' => 'ENUM', 'constraint' => ['fixed', 'percentage'], 'default' => 'fixed', 'after' => 'discount'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'discount_type'],
            'additional_charges' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'other_charges'],
            'gst_enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0, 'after' => 'additional_charges'],
            'gst_rate' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0, 'after' => 'gst_enabled'],
            'gst_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0, 'after' => 'gst_rate'],
            'payment_terms' => ['type' => 'TEXT', 'null' => true, 'after' => 'notes'],
        ];
        foreach ($billFields as $field => $definition) {
            if (!$this->db->fieldExists($field, 'bills')) {
                $this->forge->addColumn('bills', [$field => $definition]);
            }
        }

        $this->forge->modifyColumn('bills', [
            'status' => [
                'name' => 'status',
                'type' => 'ENUM',
                'constraint' => ['draft', 'unpaid', 'pending', 'partially_paid', 'paid', 'overdue', 'cancelled'],
                'default' => 'unpaid',
            ],
        ]);

        $itemFields = [
            'amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ];
        foreach ($itemFields as $field => $definition) {
            if (!$this->db->fieldExists($field, 'bill_items')) {
                $this->forge->addColumn('bill_items', [$field => $definition]);
            }
        }
        if ($this->db->fieldExists('quantity', 'bill_items')) {
            $this->forge->modifyColumn('bill_items', [
                'quantity' => ['name' => 'quantity', 'type' => 'DECIMAL', 'constraint' => '12,3', 'default' => null, 'null' => true],
            ]);
        }
        if ($this->db->fieldExists('line_total', 'bill_items')) {
            $this->db->query('UPDATE bill_items SET amount = line_total WHERE amount = 0 AND line_total <> 0');
            $this->db->query('UPDATE bill_items SET amount = quantity * rate WHERE amount = 0 AND line_total = 0 AND quantity IS NOT NULL');
        }

        if ($this->db->tableExists('bill_payments') && $this->db->tableExists('payments')) {
            $legacyPayments = $this->db->table('bill_payments')->get()->getResultArray();
            foreach ($legacyPayments as $payment) {
                $reference = 'BILLPAY-' . $payment['id'];
                if ($this->db->table('payments')->where('payment_reference', $reference)->countAllResults() > 0) {
                    continue;
                }

                $bill = $this->db->table('bills')->where('id', $payment['bill_id'])->get()->getRowArray();
                if (!$bill) {
                    continue;
                }
                $this->db->table('payments')->insert([
                    'payment_reference' => $reference,
                    'payment_type' => 'bill',
                    'payment_date' => $payment['payment_date'],
                    'bill_id' => $payment['bill_id'],
                    'project_id' => $bill['project_id'],
                    'site_id' => $bill['site_id'],
                    'amount' => $payment['amount'],
                    'payment_method' => $payment['payment_method'],
                    'transaction_reference' => $payment['reference'],
                    'remarks' => $payment['notes'],
                    'created_by' => $payment['created_by'],
                    'created_at' => $payment['created_at'],
                ]);
            }
        }

        if ($this->db->tableExists('payments')) {
            $this->db->query(
                "UPDATE bills b SET b.paid_amount = COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.bill_id = b.id AND p.payment_type = 'bill' AND p.status = 'active'), 0)"
            );
        }
        $this->db->query("UPDATE bills SET subtotal = amount WHERE subtotal = 0 AND amount > 0");
        $this->db->query("UPDATE bills SET discount_value = discount WHERE discount_value = 0 AND discount > 0");
        $this->db->query("UPDATE bills SET gst_enabled = 1, gst_amount = tax WHERE tax > 0 AND gst_amount = 0");
        $this->db->query("UPDATE bills SET status = 'unpaid' WHERE status = 'pending'");
    }

    public function down(): void
    {
        // Existing bill and payment records are retained when rolling this migration back.
    }
}
