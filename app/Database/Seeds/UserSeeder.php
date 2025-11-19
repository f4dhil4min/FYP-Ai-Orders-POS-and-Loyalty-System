<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run()
    {
        $users = [
            [
                'name' => 'Branch Manager',
                'email' => 'branch@example.com',
                'password' => password_hash('1234', PASSWORD_DEFAULT),
                'role' => 'branch',
                'branch_id' => null
            ],
            [
                'name' => 'Counter Staff',
                'email' => 'counter@example.com',
                'password' => password_hash('1234', PASSWORD_DEFAULT),
                'role' => 'counter',
                'branch_id' => 1
            ],
            [
                'name' => 'Kitchen Staff',
                'email' => 'kitchen@example.com',
                'password' => password_hash('1234', PASSWORD_DEFAULT),
                'role' => 'kitchen',
                'branch_id' => 1
            ],
            [
                'name' => 'Customer Test',
                'email' => 'customer@example.com',
                'password' => password_hash('1234', PASSWORD_DEFAULT),
                'role' => 'customer',
                'branch_id' => null
            ],
        ];

        $this->db->table('users')->insertBatch($users);
    }
}
