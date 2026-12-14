<?php
namespace App\Models;
use CodeIgniter\Model;
class ProjectDocumentModel extends Model
{
    protected $table = 'project_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['project_id','site_id','document_category','document_name','file_path','file_type','file_size','description','uploaded_by','uploaded_at','deleted_at'];
}
