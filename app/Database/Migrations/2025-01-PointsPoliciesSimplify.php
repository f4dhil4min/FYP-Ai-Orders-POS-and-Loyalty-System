<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PointsPoliciesSimplify extends Migration
{
    public function up()
    {
        // Drop extra columns if they exist
        $fieldsToDrop = ['min_redeem_points','max_redeem_percent','rounding','start_at','end_at'];
        foreach ($fieldsToDrop as $col) {
            if ($this->db->fieldExists($col, 'points_policies')) {
                $this->forge->dropColumn('points_policies', $col);
            }
        }

        // Ensure required columns exist (create if missing)
        $add = [];
        if (!$this->db->fieldExists('earn_rate', 'points_policies')) {
            $add['earn_rate'] = ['type'=>'DECIMAL','constraint'=>'10,4','null'=>false,'default'=>'1.0000'];
        }
        if (!$this->db->fieldExists('redeem_value', 'points_policies')) {
            $add['redeem_value'] = ['type'=>'DECIMAL','constraint'=>'10,4','null'=>false,'default'=>'0.0100'];
        }
        if (!$this->db->fieldExists('expiry_days', 'points_policies')) {
            $add['expiry_days'] = ['type'=>'INT','constraint'=>11,'null'=>false,'default'=>365];
        }
        if (!empty($add)) $this->forge->addColumn('points_policies', $add);
    }

    public function down()
    {
        // Recreate dropped columns (best effort defaults)
        $this->forge->addColumn('points_policies', [
            'min_redeem_points' => ['type'=>'INT','constraint'=>11,'null'=>false,'default'=>0],
            'max_redeem_percent'=> ['type'=>'INT','constraint'=>3,'null'=>false,'default'=>100],
            'rounding'          => ['type'=>'VARCHAR','constraint'=>10,'null'=>false,'default'=>'floor'],
            'start_at'          => ['type'=>'DATETIME','null'=>true],
            'end_at'            => ['type'=>'DATETIME','null'=>true],
        ]);
    }
}
