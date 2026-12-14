<?php
namespace App\Models;
use CodeIgniter\Model;
class SiteMilestoneModel extends Model
{
    protected $table = 'site_milestones';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['project_id','site_id','title','description','start_date','end_date','status','priority','responsible_user_id','created_by'];
}
