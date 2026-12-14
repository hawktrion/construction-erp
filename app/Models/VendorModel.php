<?php
namespace App\Models;
use CodeIgniter\Model;
class VendorModel extends Model
{
    protected $table='vendors'; protected $primaryKey='id'; protected $returnType='array'; protected $useTimestamps=true;
    protected $allowedFields=['name','contact_name','phone','email','address','gst_number','bank_details','category','notes'];
}
