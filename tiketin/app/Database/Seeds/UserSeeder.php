<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = $this->db->table('roles')
            ->where('role_name', 'Super Admin')
            ->get()
            ->getRowArray();

        if ($adminRole === null) {
            throw new \RuntimeException('Role "Super Admin" belum tersedia. Jalankan RoleSeeder terlebih dahulu.');
        }

        $email  = 'admin@tiketin.local';
        $exists = $this->db->table('users')->where('email', $email)->get()->getRowArray();

        if ($exists === null) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('users')->insert([
                'role_id'    => $adminRole['id'],
                'name'       => 'Super Admin TIKETIN',
                'email'      => $email,
                'password'   => password_hash('Admin123!', PASSWORD_DEFAULT),
                'phone'      => '081200000001',
                'status'     => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
