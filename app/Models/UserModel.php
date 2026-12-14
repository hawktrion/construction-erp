<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'email', 'password_hash', 'role', 'status'];
    protected $validationRules = [
        'name' => 'required|max_length[150]',
        'email' => 'required|valid_email|max_length[150]',
        'password_hash' => 'required|max_length[255]',
        'role' => 'required|in_list[Admin,Project Manager,Site Engineer,Accountant,Staff]',
        'status' => 'required|in_list[active,inactive]',
    ];
}
