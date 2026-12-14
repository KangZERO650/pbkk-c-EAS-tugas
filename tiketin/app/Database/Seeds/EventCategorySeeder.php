<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EventCategorySeeder extends Seeder
{
    public function run(): void
    {
        $now        = date('Y-m-d H:i:s');
        $categories = [
            [
                'category_name' => 'Seminar & Workshop',
                'slug'          => 'seminar-workshop',
                'description'   => 'Tingkatkan keahlian bersama praktisi industri dan akademisi.',
            ],
            [
                'category_name' => 'Konser & Pertunjukan',
                'slug'          => 'konser-pertunjukan',
                'description'   => 'Konser musik, teater, dan pertunjukan seni pilihan.',
            ],
            [
                'category_name' => 'Kegiatan Pendidikan',
                'slug'          => 'kegiatan-pendidikan',
                'description'   => 'Bootcamp, kuliah tamu, olimpiade, dan expo kampus.',
            ],
            [
                'category_name' => 'Festival & Pameran',
                'slug'          => 'festival-pameran',
                'description'   => 'Pameran kreatif, kuliner, seni rupa, dan festival budaya.',
            ],
            [
                'category_name' => 'Kegiatan Komunitas',
                'slug'          => 'kegiatan-komunitas',
                'description'   => 'Meetup developer, diskusi hobi, dan jejaring komunitas lokal.',
            ],
        ];

        $builder = $this->db->table('event_categories');
        foreach ($categories as $cat) {
            $exists = $builder->where('slug', $cat['slug'])->get()->getRowArray();
            if ($exists === null) {
                $builder->insert([
                    'category_name' => $cat['category_name'],
                    'slug'          => $cat['slug'],
                    'description'   => $cat['description'],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
