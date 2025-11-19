<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWalletsTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id'=>['type'=>'INT','auto_increment'=>true],
        'user_id'=>['type'=>'INT'],
        'balance_cents'=>['type'=>'BIGINT','default'=>0],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('wallets');
}


    public function down()
    {
        //
    }
}
