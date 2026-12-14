<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpenseModel extends Model
{
    protected $table = 'expenses';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'title', 'project_id', 'site_id', 'vendor_id', 'category_id', 'subcategory_id',
        'expense_date', 'amount', 'subtotal', 'tax', 'discount', 'total_amount',
        'description', 'vendor_name', 'reference_number', 'notes', 'payment_status',
        'payment_method', 'transaction_reference', 'approval_status', 'created_by', 'approved_by',
    ];
    protected $validationRules = [
        'title' => 'required|max_length[150]',
        'project_id' => 'required|is_natural_no_zero',
        'site_id' => 'permit_empty|is_natural_no_zero',
        'vendor_id' => 'permit_empty|is_natural_no_zero',
        'category_id' => 'required|is_natural_no_zero',
        'expense_date' => 'required|valid_date[Y-m-d]',
        'amount' => 'required|decimal|greater_than[0]',
        'subtotal' => 'permit_empty|decimal',
        'tax' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'discount' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'total_amount' => 'permit_empty|decimal',
        'payment_status' => 'required|in_list[paid,unpaid]',
        'payment_method' => 'permit_empty|max_length[50]',
        'reference_number' => 'permit_empty|max_length[50]',
        'description' => 'permit_empty|max_length[5000]',
        'approval_status' => 'permit_empty|in_list[pending,approved,rejected]',
    ];
    protected $validationMessages = [
        'title' => [
            'required' => 'Expense title is required.',
            'max_length' => 'Expense title cannot exceed 150 characters.',
        ],
        'project_id' => ['required' => 'Select a project.', 'is_natural_no_zero' => 'Select a valid project.'],
        'category_id' => ['required' => 'Select a category.', 'is_natural_no_zero' => 'Select a valid category.'],
        'expense_date' => ['required' => 'Expense date is required.', 'valid_date' => 'Enter a valid expense date.'],
        'amount' => ['required' => 'Amount is required.', 'decimal' => 'Enter a valid amount.', 'greater_than' => 'Amount must be greater than zero.'],
        'payment_status' => ['required' => 'Payment status is required.', 'in_list' => 'Select a valid payment status.'],
    ];
}
