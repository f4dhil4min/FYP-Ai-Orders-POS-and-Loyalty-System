<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWalletTopupsTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id'=>['type'=>'INT','auto_increment'=>true],
        'user_id'=>['type'=>'INT'],
        'bill_code'=>['type'=>'VARCHAR','constraint'=>100],
        'amount'=>['type'=>'DECIMAL','constraint'=>'10,2'],
        'status'=>['type'=>'ENUM','constraint'=>['pending','paid','failed'],'default'=>'pending'],
        'created_at'=>['type'=>'DATETIME','null'=>true],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('wallet_topups');
}


    public function down()
    {
        //
    }
}
