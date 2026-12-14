<?php
namespace App\Models;
use CodeIgniter\Model;
class SiteUserModel extends Model
{
    protected $table = 'site_users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['site_id','project_id','user_id','site_role','assignment_date','assignment_end_date','assignment_status','notes','created_by'];
}
