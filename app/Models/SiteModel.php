<?php

namespace App\Models;

use CodeIgniter\Model;

class SiteModel extends Model
{
    protected $table = 'sites';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'project_id','name','code','site_code','location','address','city','state','pin_code','description',
        'contact_person','contact_number','site_engineer_id','site_supervisor_id','start_date',
        'expected_completion_date','actual_completion_date','budget','priority','status','notes','created_by','updated_by'
    ];
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    protected $validationRules = [
        'project_id' => 'required|is_natural_no_zero',
        'name' => 'required|min_length[2]|max_length[150]',
        'code' => 'required|max_length[30]',
        'location' => 'permit_empty|max_length[255]',
        'start_date' => 'permit_empty|valid_date',
        'expected_completion_date' => 'permit_empty|valid_date',
        'actual_completion_date' => 'permit_empty|valid_date',
        'budget' => 'permit_empty|decimal',
        'priority' => 'required|in_list[low,medium,high,critical]',
        'status' => 'required|in_list[planned,active,on_hold,completed,inactive]',
    ];
}
