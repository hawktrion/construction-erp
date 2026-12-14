<?php
namespace App\Models;
use CodeIgniter\Model;
class ProjectUserModel extends Model
{
    protected $table = 'project_users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['project_id','user_id','project_role','assignment_date','assignment_end_date','assignment_status','notes','created_by'];
}
