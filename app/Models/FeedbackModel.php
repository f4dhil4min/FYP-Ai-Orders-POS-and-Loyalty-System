<?php
// app/Models/FeedbackModel.php
namespace App\Models;

use CodeIgniter\Model;

class FeedbackModel extends Model
{
    protected $table         = 'feedbacks';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'user_id','order_id','branch_id','rating','comment','image_path',
        'status','admin_reply','admin_id','replied_at','created_at','updated_at'
    ];
    protected $useTimestamps = false; // we set created_at/updated_at manually
}

