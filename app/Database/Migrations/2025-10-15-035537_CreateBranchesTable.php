<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBranchesTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id' => ['type'=>'INT','auto_increment'=>true],
        'name'=>['type'=>'VARCHAR','constraint'=>100],
        'code'=>['type'=>'VARCHAR','constraint'=>20],
        'address'=>['type'=>'TEXT','null'=>true],
        'created_at'=>['type'=>'DATETIME','null'=>true],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('branches');
}


    public function down()
    {
        //
    }
}
