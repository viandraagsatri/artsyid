<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Ambil user_id milik artist yang sudah punya profil di artist_profiles (user_id = 1)
        $artistId = DB::table('artist_profiles')
            ->join('users', 'users.id', '=', 'artist_profiles.user_id')
            ->where('users.role', 'artist')
            ->value('artist_profiles.user_id');

        // Fallback jika role user id 1 belum diubah ke 'artist'
        if (!$artistId) {
            $artistId = DB::table('artist_profiles')->value('user_id');
        }

        if (!$artistId) {
            $this->command->error('Data artist_profiles masih kosong. Pastikan profil artist sudah dibuat.');
            return;
        }

        // 1. Seed tabel categories sesuai spesialisasi gambar di TOS
        $categories = [
            ['name' => 'Anime & Fanart', 'slug' => 'anime-fanart'],
            ['name' => 'Game Character', 'slug' => 'game-character'],
            ['name' => 'Real Person Portrait', 'slug' => 'real-person-portrait'],
            ['name' => 'Chibi & Emote', 'slug' => 'chibi-emote'],
            ['name' => 'Original Character', 'slug' => 'original-character'],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'created_at' => $now,
                ]
            );
        }

        $catIds = DB::table('categories')->pluck('id', 'slug');

        // 2. Seed tabel commission_menus (semua terhubung ke artist_id = 1)
        $commissions = [
            [
                'category_id' => $catIds['anime-fanart'],
                'title' => 'Anime Style Half-Body Illustration',
                'description' => 'Ilustrasi karakter anime dari kepala hingga pinggang dengan full shading dan background simpel. Cocok untuk fanart karakter favorit atau foto profil.',
                'base_price' => 150000.00,
                'estimated_days' => 7,
                'max_revision' => 3,
                'dp_percentage' => 50.00,
                'available_slots' => 3,
                'request_type' => 'custom',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['game-character'],
                'title' => 'Game Character Fanart Full-Body',
                'description' => 'Ilustrasi full-body karakter game (RPG, gacha, atau MOBA) lengkap dengan detail kostum dan senjata. File dikirim dalam PNG resolusi tinggi.',
                'base_price' => 320000.00,
                'estimated_days' => 12,
                'max_revision' => 3,
                'dp_percentage' => 50.00,
                'available_slots' => 2,
                'request_type' => 'custom',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['real-person-portrait'],
                'title' => 'Stylized Real Person Portrait (Bust-Up)',
                'description' => 'Mengubah foto asli (diri sendiri, teman, atau idol) menjadi ilustrasi gaya semi-anime dari kepala hingga dada dengan pewarnaan lembut.',
                'base_price' => 125000.00,
                'estimated_days' => 5,
                'max_revision' => 2,
                'dp_percentage' => 50.00,
                'available_slots' => 4,
                'request_type' => 'custom',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['real-person-portrait'],
                'title' => 'Couple Portrait Real Person',
                'description' => 'Ilustrasi 2 orang berdasarkan foto referensi untuk hadiah ulang tahun, wisuda, atau anniversary. Bebas pilih warna latar pastel.',
                'base_price' => 230000.00,
                'estimated_days' => 8,
                'max_revision' => 2,
                'dp_percentage' => 50.00,
                'available_slots' => 2,
                'request_type' => 'custom',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['chibi-emote'],
                'title' => 'Chibi Icon Anime / Karakter Game',
                'description' => 'Gambar chibi lucu kepala sampai bahu dengan pengerjaan cepat. Cocok untuk avatar Discord, TikTok, atau stiker pribadi.',
                'base_price' => 55000.00,
                'estimated_days' => 2,
                'max_revision' => 1,
                'dp_percentage' => 100.00,
                'available_slots' => 6,
                'request_type' => 'instant',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['anime-fanart'],
                'title' => 'YCH Polaroid Couple (Anime / Game)',
                'description' => 'Template pose couple ala foto polaroid, tinggal kirim referensi 2 karakter anime atau game. Tidak mengubah pose dasar, proses lebih cepat.',
                'base_price' => 110000.00,
                'estimated_days' => 3,
                'max_revision' => 1,
                'dp_percentage' => 100.00,
                'available_slots' => 5,
                'request_type' => 'instant',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['original-character'],
                'title' => 'OC Character Reference Sheet',
                'description' => 'Lembar referensi original character lengkap tampak depan-belakang, palet warna, dan 2 ekspresi tambahan.',
                'base_price' => 400000.00,
                'estimated_days' => 14,
                'max_revision' => 3,
                'dp_percentage' => 50.00,
                'available_slots' => 0, // Untuk tes tampilan UI saat slot penuh
                'request_type' => 'custom',
                'is_active' => true,
            ],
            [
                'category_id' => $catIds['game-character'],
                'title' => 'Splash Art Game Character + Background',
                'description' => 'Ilustrasi dinamis karakter game lengkap dengan efek pencahayaan dan latar belakang detail resolusi 4K.',
                'base_price' => 650000.00,
                'estimated_days' => 21,
                'max_revision' => 4,
                'dp_percentage' => 50.00,
                'available_slots' => 1,
                'request_type' => 'custom',
                'is_active' => false, // Untuk tes tampilan/filter menu nonaktif
            ],
        ];

        foreach ($commissions as $item) {
            DB::table('commission_menus')->updateOrInsert(
                [
                    'artist_id' => $artistId,
                    'title' => $item['title'],
                ],
                array_merge($item, [
                    'artist_id' => $artistId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
            );
        }

        $this->command->info("KatalogSeeder selesai dijalankan untuk artist user_id = {$artistId}.");
    }
}