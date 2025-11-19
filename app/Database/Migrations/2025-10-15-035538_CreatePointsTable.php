<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePointsTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id'=>['type'=>'INT','auto_increment'=>true],
        'user_id'=>['type'=>'INT'],
        'points'=>['type'=>'INT','default'=>0],
        'type'=>['type'=>'ENUM','constraint'=>['earn','redeem']],
        'reason'=>['type'=>'VARCHAR','constraint'=>255,'null'=>true],
        'created_at'=>['type'=>'DATETIME','null'=>true],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('points');
}


    public function down()
    {
        //
    }
}
