<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Satu akun pemilik usaha per usaha demo + menetapkan kepemilikan loker.
 *
 * Latar: seeder lama membuat sebagian loker dengan user_id NULL sehingga
 * loker tidak punya pemilik. Seeder ini idempoten (updateOrCreate) dan
 * memakai password bersama dari env DEMO_OWNERS_PASSWORD agar kredensial
 * stabil antar reseed.
 */
class DemoOwnersSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEMO_OWNERS_PASSWORD');

        if (! $password) {
            $this->command?->warn('DEMO_OWNERS_PASSWORD kosong - akun pemilik demo dilewati.');
            return;
        }

        $owners = [
            ['email' => 'kopi@loker.com',    'name' => 'Sari Kopi',      'telepon' => '6281200000011', 'kategori' => 'Kuliner & F&B',        'usaha' => 'Kopi Sejahtera UMKM'],
            ['email' => 'digital@loker.com', 'name' => 'Dimas Kreatif',  'telepon' => '6281200000012', 'kategori' => 'Teknologi & Digital',  'usaha' => 'Digital Creative Studio'],
            ['email' => 'bimbel@loker.com',  'name' => 'Rina Bimbel',    'telepon' => '6281200000013', 'kategori' => 'Pendidikan & Pelatihan', 'usaha' => 'Bimbel Cerdas Prestasi'],
            ['email' => 'emas@loker.com',    'name' => 'Yusuf Emas',     'telepon' => '6281200000014', 'kategori' => 'Retail & Toko',        'usaha' => 'Toko Emas & Perhiasan Jaya'],
            ['email' => 'boutique@loker.com','name' => 'Lina Boutique',  'telepon' => '6281200000015', 'kategori' => 'Fashion & Clothing',   'usaha' => 'Boutique Cantik Bontang'],
            ['email' => 'villa@loker.com',   'name' => 'Made Villa',     'telepon' => '6281200000016', 'kategori' => 'Jasa & Layanan',       'usaha' => 'Tenggarong Villa & Resto'],
            ['email' => 'snack@loker.com',   'name' => 'Wati Snack',     'telepon' => '6281200000017', 'kategori' => 'Kuliner & F&B',        'usaha' => 'Snack Crispy Nusantara'],
        ];

        foreach ($owners as $o) {
            $user = User::updateOrCreate(
                ['email' => $o['email']],
                [
                    'name'              => $o['name'],
                    'phone'             => $o['telepon'],
                    'password'          => Hash::make($password),
                    'role'              => 'pemilik_usaha',
                    'phone_verified_at' => now(),
                ]
            );

            BusinessProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nama_pemilik'   => $o['name'],
                    'nama_usaha'     => $o['usaha'],
                    'no_hp'          => $o['telepon'],
                    'kategori_usaha' => $o['kategori'],
                    'deskripsi_usaha'=> 'Usaha UMKM demo Kalimantan Timur.',
                    'profil_lengkap' => true,
                ]
            );

            // Loker milik usaha ini menjadi milik akun pemiliknya.
            JobListing::where('nama_usaha', $o['usaha'])->update([
                'user_id'  => $user->id,
                'nomor_wa' => $o['telepon'],
            ]);

            $this->command?->info("Owner {$o['email']} -> {$o['usaha']}");
        }

        // Sisa loker tanpa pemilik (jika ada) tetap dipegang pemilik utama.
        $utama = User::where('email', 'umkm@loker.com')->first();
        if ($utama) {
            JobListing::whereNull('user_id')->update(['user_id' => $utama->id]);
        }
    }
}
