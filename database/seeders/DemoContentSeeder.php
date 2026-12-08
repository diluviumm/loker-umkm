<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use App\Models\Category;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * F40 (Gelombang 4) — konten demo realistis sebelum sidang + pembersihan
 * artefak data uji. Jalankan MANUAL di server (bukan bagian DatabaseSeeder):
 *
 *   php artisan db:seed --class=DemoContentSeeder --force
 *
 * Idempoten: loker pakai slug stabil (updateOrCreate), owner demo pakai
 * email unik (firstOrCreate), cleanup pakai predikat eksak. DATA USER NYATA
 * TIDAK DISentuh (registran asli seperti WARUNG AMANDA dibiarkan utuh).
 *
 * Nomor WA owner demo memakai pola 6281200000021..032 (pola demo seperti
 * seeder sebelumnya — bukan nomor pribadi siapa pun).
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->cleanTestData();
        $this->seedListings();
        $this->ensurePublicSlugs();
    }

    private function cleanTestData(): void
    {
        // 1) Hapus loker uji "admin" / usaha "Freelance" / Paser
        //    (permintaan eksplisit Mael, 9 Des 2026).
        $deleted = JobListing::where('posisi', 'admin')
            ->where('nama_usaha', 'Freelance')
            ->delete();

        // 2) Perbaiki typo lokasi & ketidaksesuaian nama usaha vs kota.
        JobListing::where('lokasi', 'Tenggarongkpapan')->update(['lokasi' => 'Kutai Kartanegara']);
        JobListing::where('nama_usaha', 'Boutique Cantik Bontang')->where('lokasi', 'Berau')->update(['lokasi' => 'Bontang']);
        JobListing::where('nama_usaha', 'Tenggarong Villa & Resto')->update(['lokasi' => 'Kutai Kartanegara']);

        $this->command?->info("Cleanup: {$deleted} loker uji dihapus; lokasi typo/konsistensi diperbaiki.");
    }

    /** Slug halaman publik untuk semua profil lengkap (fitur F13). */
    private function ensurePublicSlugs(): void
    {
        BusinessProfile::where('profil_lengkap', true)->get()->each(function (BusinessProfile $p) {
            $p->ensurePublicSlug();
        });
    }

    private function seedListings(): void
    {
        $ownerPassword = env('DEMO_OWNERS_PASSWORD') ?: 'password123';

        // Titik pusat kota (jitter kecil per loker agar pin tidak bertumpuk).
        $geo = [
            'Samarinda'           => [-0.502, 117.153],
            'Balikpapan'           => [-1.238, 116.853],
            'Bontang'             => [0.133, 117.494],
            'Kutai Kartanegara'   => [-0.434, 116.947],
            'Kutai Timur'         => [0.447, 117.523],
            'Berau'               => [2.144, 117.492],
            'Penajam Paser Utara' => [-0.150, 116.900],
        ];

        $blueprints = $this->blueprints();

        $i = 0;
        foreach ($blueprints as $bp) {
            $i++;

            $cat = Category::firstOrCreate(
                ['slug' => Str::slug($bp['kategori'])],
                ['nama' => $bp['kategori'], 'icon' => $bp['icon']]
            );

            // Owner demo (idempoten via email unik).
            $owner = User::firstOrCreate(
                ['email' => $bp['owner_email']],
                [
                    'name'              => $bp['owner_name'],
                    'phone'             => $bp['owner_phone'],
                    'password'          => Hash::make($ownerPassword),
                    'role'              => User::ROLE_OWNER,
                    'phone_verified_at' => now(),
                ]
            );

            $base = $geo[$bp['kota']] ?? [null, null];

            $profile = BusinessProfile::firstOrCreate(
                ['user_id' => $owner->id],
                [
                    'nama_pemilik'    => $bp['owner_name'],
                    'nama_usaha'      => $bp['usaha'],
                    'no_hp'           => $bp['owner_phone'],
                    'alamat_usaha'    => $bp['kota'] . ', Kalimantan Timur',
                    'kategori_usaha'  => $bp['kategori'],
                    'deskripsi_usaha' => $bp['deskripsi_usaha'],
                    'profil_lengkap'  => true,
                    'latitude'        => $base[0] !== null ? $base[0] + ($i % 5) * 0.004 : null,
                    'longitude'       => $base[1] !== null ? $base[1] + ($i % 7) * 0.004 : null,
                ]
            );

            $pending = ($bp['status'] ?? 'aktif') === 'pending';

            JobListing::updateOrCreate(
                ['slug' => $bp['slug']],
                [
                    'user_id'             => $owner->id,
                    'business_profile_id' => $profile->id,
                    'category_id'         => $cat->id,
                    'nama_usaha'          => $bp['usaha'],
                    'posisi'              => $bp['posisi'],
                    'deskripsi'           => $bp['deskripsi'],
                    'syarat'              => $bp['syarat'] ?? null,
                    'lokasi'              => $bp['kota'],
                    'tipe_pekerjaan'      => $bp['tipe'],
                    'tipe_kerja'          => $bp['tipe_kerja'] ?? 'Onsite',
                    'pendidikan'          => $bp['pendidikan'] ?? null,
                    'pengalaman'          => $bp['pengalaman'] ?? null,
                    'gaji'                => $bp['gaji'],
                    'salary_min'          => $bp['salary_min'] ?? null,
                    'salary_max'          => $bp['salary_max'] ?? null,
                    'nomor_wa'            => $owner->phone,
                    'status'              => $pending ? 'pending' : 'aktif',
                    'is_premium'          => ! $pending && ($bp['premium'] ?? false),
                    'approved_at'         => $pending ? null : now()->subDays(($i % 10) + 1),
                    'expires_at'          => $pending ? null : now()->addDays(30 - ($i % 10)),
                    'is_draft'            => false,
                ]
            );
        }

        $this->command?->info('Konten F40: ' . count($blueprints) . ' loker (10 aktif + 2 antrean moderasi) + owner/profil demo dibuat.');
    }

    /**
     * 12 loker UMKM realistis lintas kota Kaltim (1 premium, 2 pending).
     */
    private function blueprints(): array
    {
        return [
            [
                'slug' => 'kasir-minimarket-berkah-jaya',
                'usaha' => 'Toko Sembako Berkah Jaya',
                'posisi' => 'Kasir Minimarket',
                'kategori' => 'Admin & Kasir', 'icon' => 'fa-cash-register',
                'kota' => 'Samarinda', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMA', 'pengalaman' => 'Tidak Perlu',
                'gaji' => 'Rp 2.500.000 – Rp 3.000.000', 'salary_min' => 2500000, 'salary_max' => 3000000,
                'owner_name' => 'Buyung Saputra', 'owner_email' => 'sembako@loker.com', 'owner_phone' => '6281200000021',
                'deskripsi' => "Melayani transaksi kasir toko sembako: memindai barang, menerima pembayaran tunai maupun QRIS, merapikan display, dan mencatat stok harian.\n\nSistem shift pagi atau sore (6 jam kerja).",
                'syarat' => "Jujur, teliti, siap kerja shift, minimal SMA/SMK sederajat. Pengalaman kasir menjadi nilai tambah.",
                'deskripsi_usaha' => 'Toko sembako kelengkapan harian warga Samarinda.',
            ],
            [
                'slug' => 'barber-profesional-barber-king',
                'usaha' => 'Barber King Samarinda',
                'posisi' => 'Barber Profesional',
                'kategori' => 'Jasa & Kebersihan', 'icon' => 'fa-broom',
                'kota' => 'Samarinda', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMK', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 2.500.000 + komisi', 'salary_min' => 2500000, 'salary_max' => null,
                'premium' => true,
                'owner_name' => 'Rizky Hidayat', 'owner_email' => 'barbarking@loker.com', 'owner_phone' => '6281200000022',
                'deskripsi' => "Melayani potong rambut, pewarnaan, dan styling pria; memberikan pelayanan ramah kepada pelanggan; menjaga kebersihan dan sterilisasi alat barber.\n\nKomisi dari setiap layanan plus tip pelanggan.",
                'syarat' => "Pengalaman barber minimal 1 tahun, memiliki tool pribadi menjadi nilai tambah, rapi dan komunikatif.",
                'deskripsi_usaha' => 'Barbershop pria modern di pusat kota Samarinda.',
            ],
            [
                'slug' => 'waiter-server-rm-padang-sederhana',
                'usaha' => 'RM Padang Sederhana',
                'posisi' => 'Waiter / Server',
                'kategori' => 'Kuliner & Resto', 'icon' => 'fa-utensils',
                'kota' => 'Balikpapan', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMP', 'pengalaman' => 'Tidak Perlu',
                'gaji' => 'Rp 2.800.000 + tip', 'salary_min' => 2800000, 'salary_max' => null,
                'owner_name' => 'Ernawati', 'owner_email' => 'rmsederhana@loker.com', 'owner_phone' => '6281200000023',
                'deskripsi' => "Mencatat dan menyajikan pesanan makanan serta minuman, menjaga kebersihan area makan, membantu transaksi kasir pada jam sibuk, dan melayani pelanggan dengan ramah.",
                'syarat' => "Penampilan rapi, sopan, siap kerja shift sore-malam. Minimal SMP; pengalaman rumah makan menjadi nilai tambah.",
                'deskripsi_usaha' => 'Rumah makan Padang sederhana dengan cita rasa asli.',
            ],
            [
                'slug' => 'admin-cs-kilat-laundry',
                'usaha' => 'Kilat Laundry Tenggarong',
                'posisi' => 'Admin & Customer Service Laundry',
                'kategori' => 'Jasa & Kebersihan', 'icon' => 'fa-broom',
                'kota' => 'Kutai Kartanegara', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMK', 'pengalaman' => '<1 Tahun',
                'gaji' => 'Rp 2.300.000 – Rp 2.800.000', 'salary_min' => 2300000, 'salary_max' => 2800000,
                'owner_name' => 'Muhammad Ilham', 'owner_email' => 'kilatlaundry@loker.com', 'owner_phone' => '6281200000024',
                'deskripsi' => "Mencatat cucian masuk-keluar, melayani komplain pelanggan via WhatsApp, mengatur jadwal antar-jemput, dan mengoperasikan mesin kasir.",
                'syarat' => "Jujur, mampu mengoperasikan komputer dasar, domisili Tenggarong dan sekitarnya.",
                'deskripsi_usaha' => 'Laundry kilat antar-jemput area Tenggarong.',
            ],
            [
                'slug' => 'operator-jahit-butik-mak-nyam',
                'usaha' => 'Butik Jahit Mak Nyam',
                'posisi' => 'Operator Jahit',
                'kategori' => 'Jasa & Kebersihan', 'icon' => 'fa-broom',
                'kota' => 'Kutai Kartanegara', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMP', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 2.200.000 – Rp 2.800.000', 'salary_min' => 2200000, 'salary_max' => 2800000,
                'owner_name' => 'Siti Aminah', 'owner_email' => 'butiknyam@loker.com', 'owner_phone' => '6281200000025',
                'deskripsi' => "Menjahit dan memperbaiki pakaian sesuai order (jestai, overlock, pasang resleting dan kancing), membaca pola sederhana, serta merawat mesin jahit.",
                'syarat' => "Pengalaman menjahit minimal 1 tahun, teliti, siap kerja di butik. Lulusan baru SMK tata busana dipersilakan melamar.",
                'deskripsi_usaha' => 'Butik jahit dan perbaikan pakaian di Tenggarong.',
            ],
            [
                'slug' => 'teknisi-ac-dingin-sejahtera',
                'usaha' => 'Dingin Sejahtera Service',
                'posisi' => 'Teknisi AC',
                'kategori' => 'Teknik & Bengkel', 'icon' => 'fa-wrench',
                'kota' => 'Bontang', 'tipe' => 'Freelance', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMK', 'pengalaman' => '>3 Tahun',
                'gaji' => 'Nego (per unit / boruan)', 'salary_min' => null, 'salary_max' => null,
                'owner_name' => 'Bagas Wicaksono', 'owner_email' => 'dinginsejah@loker.com', 'owner_phone' => '6281200000026',
                'deskripsi' => "Pemasangan AC baru, servicing berkala, isi freon, dan perbaikan AC split maupun cassette. Sistem boruan per unit dengan jadwal fleksibel.",
                'syarat' => "Pengalaman teknisi AC minimal 2 tahun, memiliki kendaraan sendiri, siap bekerja di ketinggian, jujur.",
                'deskripsi_usaha' => 'Servis dan pemasangan AC profesional area Bontang.',
            ],
            [
                'slug' => 'guru-paud-paud-ceria',
                'usaha' => 'PAUD Ceria Bontang',
                'posisi' => 'Guru PAUD',
                'kategori' => 'Guru & Pendidikan', 'icon' => 'fa-graduation-cap',
                'kota' => 'Bontang', 'tipe' => 'Part Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'S1', 'pengalaman' => '<1 Tahun',
                'gaji' => 'Rp 1.800.000 – Rp 2.200.000', 'salary_min' => 1800000, 'salary_max' => 2200000,
                'owner_name' => 'Dewi Lestari', 'owner_email' => 'paudceria@loker.com', 'owner_phone' => '6281200000027',
                'deskripsi' => "Mengajar baca-tulis-hitung dan pengembangan softskill anak usia 3-6 tahun, membuat kegiatan belajar yang menyenangkan, serta berkomunikasi dengan orang tua siswa.",
                'syarat' => "Minimal D2/S1 (PGSD atau psikologi anak menjadi nilai tambah), sabar, menyukai anak-anak.",
                'deskripsi_usaha' => 'PAUD ceria dengan pendekatan belajar sambil bermain.',
            ],
            [
                'slug' => 'asisten-apotek-apotek-sehat',
                'usaha' => 'Apotek Sehat Berau',
                'posisi' => 'Asisten Apoteker',
                'kategori' => 'Retail & Toko', 'icon' => 'fa-store',
                'kota' => 'Berau', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'D3', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 3.000.000 – Rp 3.500.000', 'salary_min' => 3000000, 'salary_max' => 3500000,
                'owner_name' => 'Ahmad Fauzi', 'owner_email' => 'apoteksehat@loker.com', 'owner_phone' => '6281200000028',
                'deskripsi' => "Membantu apoteker dalam pelayanan resep dan produk non-resep, mengelola stok obat (sistem FIFO), melayani pertanyaan pelanggan, dan menjaga kebersihan area apotek.",
                'syarat' => "D3/S1 Farmasi; lulusan baru dipersilakan melamar. Jujur, teliti, siap kerja shift.",
                'deskripsi_usaha' => 'Apotek lengkap dengan layanan antar obat area Tanjung Selor.',
            ],
            [
                'slug' => 'driver-delivery-kilim-transport',
                'usaha' => 'Kilim Transport Samarinda',
                'posisi' => 'Driver Delivery (Mobil Operasional)',
                'kategori' => 'Driver & Kurir', 'icon' => 'fa-motorcycle',
                'kota' => 'Samarinda', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMA', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 3.500.000 + insentif', 'salary_min' => 3500000, 'salary_max' => 4500000,
                'owner_name' => 'Yusuf Kristanto', 'owner_email' => 'kilimtransport@loker.com', 'owner_phone' => '6281200000029',
                'deskripsi' => "Mengantar barang dengan mobil operasional perusahaan mengikuti rute tetap, memeriksa dokumen pengiriman, serta menjaga kebersihan dan kondisi kendaraan.",
                'syarat' => "SIM A aktif, domisili Samarinda, familiar dengan peta kota, catatan mengemudi bersih.",
                'deskripsi_usaha' => 'Transportasi dan pengiriman barang antar kota di Kaltim.',
            ],
            [
                'slug' => 'barista-kopi-lumut',
                'usaha' => 'Kopi Lumut Balikpapan',
                'posisi' => 'Barista',
                'kategori' => 'Kuliner & Resto', 'icon' => 'fa-utensils',
                'kota' => 'Balikpapan', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMA', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 2.700.000 – Rp 3.200.000', 'salary_min' => 2700000, 'salary_max' => 3200000,
                'owner_name' => 'Ayu Lestari', 'owner_email' => 'kopilumut@loker.com', 'owner_phone' => '6281200000030',
                'deskripsi' => "Menyiapkan menu kopi dan non-kopi sesuai SOP, mengoperasikan mesin espresso dan grinder, melayani pelanggan dengan ramah, serta menjaga area bar tetap bersih.",
                'syarat' => "Pengalaman barista minimal 1 tahun (dilatih untuk yang bersemangat), jujur, mampu bekerja dalam tim.",
                'deskripsi_usaha' => 'Kedai kopi lokal dengan biji kopi pilihan Kaltim.',
            ],
            [
                'slug' => 'cook-jurumasak-warung-bu-tini',
                'usaha' => 'Warung Makan Bu Tini',
                'posisi' => 'Cook / Jurumasak',
                'kategori' => 'Kuliner & Resto', 'icon' => 'fa-utensils',
                'kota' => 'Samarinda', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'Tidak Ada', 'pengalaman' => '1-3 Tahun',
                'gaji' => 'Rp 2.600.000 – Rp 3.000.000', 'salary_min' => 2600000, 'salary_max' => 3000000,
                'status' => 'pending',
                'owner_name' => 'Sulastri', 'owner_email' => 'warungbutini@loker.com', 'owner_phone' => '6281200000031',
                'deskripsi' => "Menyiapkan masakan harian warung makan, mengambil dan mengemas pesanan, menjaga kebersihan dapur serta alat masak, dan membantu pelayanan pada jam sibuk.",
                'syarat' => "Pengalaman masak di warung/rumah makan minimal 1 tahun, siap kerja fisik, jujur.",
                'deskripsi_usaha' => 'Warung makan rumahan dengan menu Nusantara.',
            ],
            [
                'slug' => 'mekanik-motor-otomotif-maju-jaya',
                'usaha' => 'Otomotif Maju Jaya',
                'posisi' => 'Mekanik Motor',
                'kategori' => 'Teknik & Bengkel', 'icon' => 'fa-wrench',
                'kota' => 'Bontang', 'tipe' => 'Full Time', 'tipe_kerja' => 'Onsite',
                'pendidikan' => 'SMK', 'pengalaman' => '>3 Tahun',
                'gaji' => 'Rp 2.800.000 + bonus servis', 'salary_min' => 2800000, 'salary_max' => 3500000,
                'status' => 'pending',
                'owner_name' => 'Hamzah', 'owner_email' => 'otomotifmajujaya@loker.com', 'owner_phone' => '6281200000032',
                'deskripsi' => "Melakukan servis berkala dan perbaikan motor (turun mesin, kelistrikan, CVT, rem), memberikan penjelasan servis kepada pelanggan, dan menjaga kerapian bengkel.",
                'syarat' => "Pengalaman mekanik motor minimal 2 tahun, memahami injeksi menjadi nilai tambah, memiliki kendaraan sendiri.",
                'deskripsi_usaha' => 'Bengkel motor lengkap dengan mekanik berpengalaman.',
            ],
        ];
    }
}
