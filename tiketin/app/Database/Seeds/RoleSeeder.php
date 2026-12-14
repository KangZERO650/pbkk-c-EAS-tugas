<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $now   = date('Y-m-d H:i:s');
        $roles = [
            [
                'role_name'   => 'Super Admin',
                'description' => 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.',
            ],
            [
                'role_name'   => 'Event Organizer',
                'description' => 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan acara yang menjadi kewenangannya.',
            ],
            [
                'role_name'   => 'Ticket Officer',
                'description' => 'Memindai QR Code, memvalidasi tiket, dan memeriksa status kehadiran.',
            ],
            [
                'role_name'   => 'Customer',
                'description' => 'Mencari acara, memesan tiket, membayar, mengunduh e-ticket, dan melihat riwayat.',
            ],
        ];

        $builder = $this->db->table('roles');
        foreach ($roles as $role) {
            $exists = $builder->where('role_name', $role['role_name'])->get()->getRowArray();
            if ($exists === null) {
                $builder->insert([
                    'role_name'   => $role['role_name'],
                    'description' => $role['description'],
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}
