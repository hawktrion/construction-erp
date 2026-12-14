<?php

namespace App\Models;

use CodeIgniter\Model;

class ClientModel extends Model
{
    protected $table = 'clients';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name',
        'contact_person',
        'phone',
        'email',
        'billing_address',
        'site_address',
        'gst_number',
        'notes',
    ];
}
