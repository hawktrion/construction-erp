<?php

namespace App\Models;

use CodeIgniter\Model;

class ProjectModel extends Model
{
    protected $table = 'projects';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'project_code','name','client','client_id','description','location','address','city','state','pin_code',
        'contact_person','contact_number','email','start_date','expected_completion_date','actual_completion_date',
        'budget','estimated_cost','contract_amount','project_manager_id','priority','status','progress','notes',
        'created_by','updated_by'
    ];
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    protected $validationRules = [
        'project_code' => 'required|max_length[30]',
        'name' => 'required|min_length[2]|max_length[150]',
        'client_id' => 'permit_empty|integer',
        'project_manager_id' => 'permit_empty|integer',
        'start_date' => 'required|valid_date',
        'expected_completion_date' => 'permit_empty|valid_date',
        'actual_completion_date' => 'permit_empty|valid_date',
        'budget' => 'permit_empty|decimal',
        'estimated_cost' => 'permit_empty|decimal',
        'contract_amount' => 'permit_empty|decimal',
        'progress' => 'permit_empty|integer',
        'priority' => 'required|in_list[low,medium,high,critical]',
        'status' => 'required|in_list[planned,active,on_hold,completed,cancelled]',
        'email' => 'permit_empty|valid_email|max_length[150]',
    ];
}
