<?php
namespace App\Models;
use CodeIgniter\Model;
class ProjectMilestoneModel extends Model
{
    protected $table = 'project_milestones';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['project_id','title','description','start_date','end_date','status','priority','responsible_user_id','created_by'];
}
