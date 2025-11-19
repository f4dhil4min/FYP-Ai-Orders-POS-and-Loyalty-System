<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BasicSeeder extends Seeder
{
    public function run()
{
    $userModel = new \App\Models\UserModel();
    $userModel->insert([
        'name'=>'System Admin',
        'email'=>'admin@example.com',
        'password'=>password_hash('1234', PASSWORD_DEFAULT),
        'role'=>'administrator'
    ]);
}

}
