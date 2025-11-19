<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrdersTable extends Migration
{
    public function up()
{
    $this->forge->addField([
        'id'=>['type'=>'INT','auto_increment'=>true],
        'customer_id'=>['type'=>'INT'],
        'branch_id'=>['type'=>'INT'],
        'counter_id'=>['type'=>'INT','null'=>true],
        'status'=>['type'=>'ENUM','constraint'=>['new','preparing','ready','completed','cancelled'],'default'=>'new'],
        'total'=>['type'=>'DECIMAL','constraint'=>'10,2'],
        'created_at'=>['type'=>'DATETIME','null'=>true],
    ]);
    $this->forge->addKey('id',true);
    $this->forge->createTable('orders');
}


    public function down()
    {
        //
    }
}
