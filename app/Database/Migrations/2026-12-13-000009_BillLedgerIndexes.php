<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BillLedgerIndexes extends Migration
{
    public function up(): void
    {
        $this->db->query(
            "UPDATE bills SET status = CASE WHEN status IN ('cancelled', 'draft') THEN status WHEN paid_amount >= total AND total > 0 THEN 'paid' WHEN due_date IS NOT NULL AND due_date < CURRENT_DATE() THEN 'overdue' WHEN paid_amount > 0 THEN 'partially_paid' ELSE 'unpaid' END"
        );
        if (!$this->db->query("SHOW INDEX FROM payments WHERE Key_name = 'idx_payments_bill_type_status'")->getNumRows()) {
            $this->db->query('CREATE INDEX idx_payments_bill_type_status ON payments (bill_id, payment_type, status)');
        }
        if (!$this->db->query("SHOW INDEX FROM bill_items WHERE Key_name = 'idx_bill_items_bill_sort'")->getNumRows()) {
            $this->db->query('CREATE INDEX idx_bill_items_bill_sort ON bill_items (bill_id, sort_order, id)');
        }
    }

    public function down(): void
    {
        // Keep the bill and payment schema intact when rolling this migration back.
    }
}
