<?php
namespace App\Models;
use CodeIgniter\Model;
class SiteActivityModel extends Model
{
    protected $table = 'site_activities';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['site_id','activity_type','description','performed_by','created_at'];
}
