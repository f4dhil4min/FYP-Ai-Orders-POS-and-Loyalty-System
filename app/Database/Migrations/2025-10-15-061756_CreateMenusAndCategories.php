<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMenusAndCategories extends Migration
{
    public function up()
    {
        // Categories table
        $this->forge->addField([
            'id'         => ['type'=>'INT','auto_increment'=>true],
            'name'       => ['type'=>'VARCHAR','constraint'=>100],
            'created_at' => ['type'=>'DATETIME','null'=>true],
            'updated_at' => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('categories');

        // Menus table
        $this->forge->addField([
            'id'          => ['type'=>'INT','auto_increment'=>true],
            'category_id' => ['type'=>'INT'],
            'name'        => ['type'=>'VARCHAR','constraint'=>150],
            'price'       => ['type'=>'DECIMAL','constraint'=>'10,2'],
            'image'       => ['type'=>'VARCHAR','constraint'=>255,'null'=>true],
            'description' => ['type'=>'TEXT','null'=>true],
            'status'      => ['type'=>'ENUM','constraint'=>['active','inactive'],'default'=>'active'],
            'created_at'  => ['type'=>'DATETIME','null'=>true],
            'updated_at'  => ['type'=>'DATETIME','null'=>true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('menus');
    }

    public function down()
    {
        $this->forge->dropTable('menus');
        $this->forge->dropTable('categories');
    }
}
