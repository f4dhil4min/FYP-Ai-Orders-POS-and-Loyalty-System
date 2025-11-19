<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateVouchersTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id'=>['type'=>'INT','auto_increment'=>true],
        'code'=>['type'=>'VARCHAR','constraint'=>50],
        'type'=>['type'=>'ENUM','constraint'=>['percent','fixed','freeitem']],
        'value'=>['type'=>'DECIMAL','constraint'=>'10,2','default'=>0.00],
        'min_spend'=>['type'=>'DECIMAL','constraint'=>'10,2','default'=>0.00],
        'usage_limit'=>['type'=>'INT','default'=>0],
        'expires_at'=>['type'=>'DATETIME','null'=>true],
        'created_at'=>['type'=>'DATETIME','null'=>true],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('vouchers');
}


    public function down()
    {
        //
    }
}
