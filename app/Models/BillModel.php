<?php

namespace App\Models;

use CodeIgniter\Model;

class BillModel extends Model
{
    protected $table = 'bills';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'vendor_id', 'client_id', 'project_id', 'site_id', 'bill_number', 'bill_date', 'due_date',
        'description', 'amount', 'subtotal', 'tax', 'discount', 'discount_type', 'discount_value',
        'other_charges', 'additional_charges', 'gst_enabled', 'gst_mode', 'gst_rate', 'gst_amount', 'total',
        'paid_amount', 'status', 'notes', 'payment_terms', 'created_by',
    ];
}
