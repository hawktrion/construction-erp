<?php
namespace App\Models;
use CodeIgniter\Model;
class ProjectActivityModel extends Model
{
    protected $table = 'project_activities';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['project_id','activity_type','description','performed_by','created_at'];
}
