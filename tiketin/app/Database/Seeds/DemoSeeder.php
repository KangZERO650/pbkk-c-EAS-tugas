<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder opsional khusus demo & UAT manual.
 * Dipanggil secara manual via: docker exec tiketin php spark db:seed DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $now   = date('Y-m-d H:i:s');
        $roles = [];
        foreach ($this->db->table('roles')->get()->getResultArray() as $row) {
            $roles[$row['role_name']] = (int) $row['id'];
        }

        // 1. Akun demo untuk setiap role non-admin
        $demoUsers = [
            [
                'role_id'  => $roles['Event Organizer'],
                'name'     => 'Nusantara Event Organizer',
                'email'    => 'organizer@tiketin.local',
                'password' => password_hash('Organizer123!', PASSWORD_DEFAULT),
                'phone'    => '081200000002',
                'status'   => 'active',
            ],
            [
                'role_id'  => $roles['Ticket Officer'],
                'name'     => 'Petugas Check-in Lapangan',
                'email'    => 'officer@tiketin.local',
                'password' => password_hash('Officer123!', PASSWORD_DEFAULT),
                'phone'    => '081200000003',
                'status'   => 'active',
            ],
            [
                'role_id'  => $roles['Customer'],
                'name'     => 'Budi Santoso',
                'email'    => 'customer@tiketin.local',
                'password' => password_hash('Customer123!', PASSWORD_DEFAULT),
                'phone'    => '081200000004',
                'status'   => 'active',
            ],
        ];

        $userIds = [];
        foreach ($demoUsers as $u) {
            $existing = $this->db->table('users')->where('email', $u['email'])->get()->getRowArray();
            if ($existing === null) {
                $u['created_at'] = $now;
                $u['updated_at'] = $now;
                $this->db->table('users')->insert($u);
                $userIds[$u['email']] = (int) $this->db->insertID();
            } else {
                $userIds[$u['email']] = (int) $existing['id'];
            }
        }

        $organizerId = $userIds['organizer@tiketin.local'];
        $officerId   = $userIds['officer@tiketin.local'];

        // 2. Ambil map kategori berdasarkan slug
        $catIds = [];
        foreach ($this->db->table('event_categories')->get()->getResultArray() as $cat) {
            $catIds[$cat['slug']] = (int) $cat['id'];
        }

        // 3. Contoh acara published + kategori tiket
        $saleStart = date('Y-m-d H:i:s', strtotime('-1 day'));
        $demoEvents = [
            [
                'slug'          => 'indonesia-tech-ai-summit-2026',
                'category_slug' => 'seminar-workshop',
                'event_name'    => 'Indonesia Tech & AI Summit 2026',
                'description'   => 'Konferensi teknologi tahunan yang membahas arsitektur web modern, kecerdasan buatan terapan, dan studi kasus transformasi digital.',
                'event_date'    => date('Y-m-d', strtotime('+14 days')),
                'start_time'    => '09:00:00',
                'end_time'      => '16:30:00',
                'venue'         => 'Dyandra Convention Center, Surabaya',
                'address'       => 'Jl. Basuki Rahmat No. 93-105, Surabaya',
                'status'        => 'published',
                'assign_officer' => true,
                'tickets'       => [
                    ['ticket_name' => 'Early Bird', 'price' => 150000, 'quota' => 50, 'max_per_order' => 4],
                    ['ticket_name' => 'Regular', 'price' => 250000, 'quota' => 150, 'max_per_order' => 5],
                    ['ticket_name' => 'VIP Access', 'price' => 450000, 'quota' => 30, 'max_per_order' => 2],
                ],
            ],
            [
                'slug'          => 'senja-nusantara-live-concert',
                'category_slug' => 'konser-pertunjukan',
                'event_name'    => 'Senja Nusantara Live Concert',
                'description'   => 'Malam pertunjukan musik lintas generasi yang menampilkan kolaborasi orkestra modern dan musisi pop indie tanah air.',
                'event_date'    => date('Y-m-d', strtotime('+21 days')),
                'start_time'    => '18:30:00',
                'end_time'      => '22:30:00',
                'venue'         => 'Istora Senayan Arena, Jakarta',
                'address'       => 'Kawasan Gelora Bung Karno, Jakarta Pusat',
                'status'        => 'published',
                'assign_officer' => true,
                'tickets'       => [
                    ['ticket_name' => 'Festival Standing', 'price' => 225000, 'quota' => 200, 'max_per_order' => 4],
                    ['ticket_name' => 'Tribune Regular', 'price' => 350000, 'quota' => 120, 'max_per_order' => 4],
                    ['ticket_name' => 'VIP Front Row', 'price' => 650000, 'quota' => 40, 'max_per_order' => 2],
                ],
            ],
            [
                'slug'          => 'surabaya-creative-culinary-fest',
                'category_slug' => 'festival-pameran',
                'event_name'    => 'Surabaya Creative & Culinary Fest',
                'description'   => 'Festival akhir pekan yang menghadirkan 80+ tenant brand lokal, instalasi seni interaktif, dan panggung akustik.',
                'event_date'    => date('Y-m-d', strtotime('+28 days')),
                'start_time'    => '10:00:00',
                'end_time'      => '21:00:00',
                'venue'         => 'Tunjungan Plaza Convention Hall, Surabaya',
                'address'       => 'Jl. Jenderal Basuki Rachmat No. 8-12, Surabaya',
                'status'        => 'published',
                'assign_officer' => true,
                'tickets'       => [
                    ['ticket_name' => '1-Day Pass', 'price' => 50000, 'quota' => 300, 'max_per_order' => 6],
                    ['ticket_name' => 'Weekend Bundle', 'price' => 85000, 'quota' => 100, 'max_per_order' => 4],
                ],
            ],
            [
                'slug'          => 'national-data-science-bootcamp',
                'category_slug' => 'kegiatan-pendidikan',
                'event_name'    => 'National Data Science Bootcamp',
                'description'   => 'Pelatihan intensif pengolahan data, visualisasi analitik, dan pemodelan prediktif dengan e-sertifikat resmi.',
                'event_date'    => date('Y-m-d', strtotime('+35 days')),
                'start_time'    => '08:30:00',
                'end_time'      => '16:00:00',
                'venue'         => 'Auditorium Riset Kampus ITS, Surabaya',
                'address'       => 'Kampus ITS Sukolilo, Surabaya',
                'status'        => 'published',
                'assign_officer' => false,
                'tickets'       => [
                    ['ticket_name' => 'Mahasiswa', 'price' => 95000, 'quota' => 100, 'max_per_order' => 3],
                    ['ticket_name' => 'Umum', 'price' => 175000, 'quota' => 80, 'max_per_order' => 4],
                ],
            ],
            [
                'slug'          => 'codeigniter-web-architecture-meetup',
                'category_slug' => 'kegiatan-komunitas',
                'event_name'    => 'CodeIgniter 4 & Web Architecture Meetup',
                'description'   => 'Sesi berbagi pengalaman membangun backend scalable dengan Service Layer, PostgreSQL, dan Docker.',
                'event_date'    => date('Y-m-d', strtotime('+42 days')),
                'start_time'    => '13:00:00',
                'end_time'      => '17:00:00',
                'venue'         => 'Koridor Coworking Space, Surabaya',
                'address'       => 'Gedung Siola Lt. 3, Jl. Tunjungan, Surabaya',
                'status'        => 'published',
                'assign_officer' => false,
                'tickets'       => [
                    ['ticket_name' => 'Community Pass', 'price' => 35000, 'quota' => 80, 'max_per_order' => 3],
                    ['ticket_name' => 'Supporter + Merch', 'price' => 85000, 'quota' => 30, 'max_per_order' => 2],
                ],
            ],
        ];

        foreach ($demoEvents as $ev) {
            $existingEvent = $this->db->table('events')->where('slug', $ev['slug'])->get()->getRowArray();
            if ($existingEvent === null) {
                $this->db->table('events')->insert([
                    'organizer_id' => $organizerId,
                    'category_id'  => $catIds[$ev['category_slug']],
                    'event_name'   => $ev['event_name'],
                    'slug'         => $ev['slug'],
                    'description'  => $ev['description'],
                    'poster'       => null,
                    'event_date'   => $ev['event_date'],
                    'start_time'   => $ev['start_time'],
                    'end_time'     => $ev['end_time'],
                    'venue'        => $ev['venue'],
                    'address'      => $ev['address'],
                    'status'       => $ev['status'],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                $eventId = (int) $this->db->insertID();
            } else {
                $eventId = (int) $existingEvent['id'];
            }

            $saleEnd = $ev['event_date'] . ' ' . $ev['start_time'];
            foreach ($ev['tickets'] as $t) {
                $existingTicket = $this->db->table('ticket_categories')
                    ->where('event_id', $eventId)
                    ->where('ticket_name', $t['ticket_name'])
                    ->get()
                    ->getRowArray();

                if ($existingTicket === null) {
                    $this->db->table('ticket_categories')->insert([
                        'event_id'      => $eventId,
                        'ticket_name'   => $t['ticket_name'],
                        'price'         => $t['price'],
                        'quota'         => $t['quota'],
                        'reserved_qty'  => 0,
                        'sold_qty'      => 0,
                        'max_per_order' => $t['max_per_order'],
                        'sale_start'    => $saleStart,
                        'sale_end'      => $saleEnd,
                        'status'        => 'active',
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }

            if ($ev['assign_officer']) {
                $existingOfficer = $this->db->table('event_officers')
                    ->where('event_id', $eventId)
                    ->where('officer_id', $officerId)
                    ->get()
                    ->getRowArray();

                if ($existingOfficer === null) {
                    $this->db->table('event_officers')->insert([
                        'event_id'    => $eventId,
                        'officer_id'  => $officerId,
                        'assigned_at' => $now,
                    ]);
                }
            }
        }
    }
}
