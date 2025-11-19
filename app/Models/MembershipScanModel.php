<?php
namespace App\Models;

use CodeIgniter\Model;

class MembershipScanModel extends Model
{
    protected $table      = 'membership_scans';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'membership_id','branch_id','staff_id','source','action',
        'points_delta','amount_rm','voucher_claim_id','ip','user_agent','created_at'
    ];
}
