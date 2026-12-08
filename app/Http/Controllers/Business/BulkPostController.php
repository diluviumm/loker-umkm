<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * F27: bulk posting loker via CSV/teks baris.
 * Setiap baris divalidasi terpisah; yang valid masuk sebagai PENDING (tetap
 * dimoderasi admin satu per satu — bulk tidak boleh melewati moderasi).
 * Maks 50 baris per unggahan + throttle di level route.
 */
class BulkPostController extends Controller
{
    public function show()
    {
        $profile = auth()->user()->businessProfile;

        return view('business.bulk-post', compact('profile'));
    }

    public function store(Request $request)
    {
        $profile = auth()->user()->businessProfile;

        if (! $profile || ! $profile->profil_lengkap) {
            return redirect()->route('business.profile.edit')
                ->with('error', 'Lengkapi profil usaha dulu sebelum posting massal.');
        }

        $request->validate([
            'csv'   => 'nullable|file|mimes:csv,txt|max:2048',
            'rows'  => 'nullable|string|max:20000',
        ], [
            'csv.max' => 'Ukuran file CSV maksimal 2MB.',
        ]);

        // F8: captcha (gated).
        if (! app(\App\Services\TurnstileService::class)->verify($request->input('cf-turnstile-response'), $request->ip())) {
            return back()->withErrors(['cf-turnstile-response' => 'Verifikasi captcha gagal.']);
        }

        $lines = [];

        if ($request->hasFile('csv')) {
            $content = file_get_contents($request->file('csv')->getRealPath());
            $lines = array_map('str_getcsv', preg_split('/\r\n|\r|\n/', trim((string) $content)));
        } elseif (filled($request->input('rows'))) {
            // Format teks: satu loker per blok, field dipisah "Label: nilai"
            foreach (preg_split('/\R{2,}/', (string) $request->input('rows')) as $block) {
                $row = [];
                foreach (preg_split('/\R/', trim($block)) as $line) {
                    if (str_contains($line, ':')) {
                        [$k, $v] = array_map('trim', explode(':', $line, 2));
                        $row[Str::slug($k)] = $v;
                    }
                }
                if ($row) {
                    $lines[] = $row;
                }
            }
        }

        // Baris pertama = header (jika terlihat seperti header) → peta kolom.
        // Baris CSV bersifat POSISIONAL, jadi lookup memakai peta ini.
        $colMap = [];

        if ($lines && $this->looksLikeHeader($lines[0])) {
            $header = array_map(fn ($h) => Str::slug(mb_strtolower(trim((string) $h))), array_shift($lines));

            foreach ($header as $idx => $name) {
                $colMap[$name] = $idx;
            }
        }

        if (count($lines) > 50) {
            $lines = array_slice($lines, 0, 50);
        }

        $categories = Category::all(['id', 'nama', 'slug']);
        $catByName = $categories->keyBy(fn ($c) => Str::slug($c->nama));
        $validKotas = config('wilayah.kota');

        $ok = 0;
        $errors = [];

        foreach (array_values($lines) as $i => $row) {
            // Baris CSV = array numerik (lookup via peta header);
            // baris mode-teks = array asosiatif (kunci sudah di-slug parser).
            $get = function (...$keys) use ($row, $colMap) {
                foreach ($keys as $key) {
                    $slug = Str::slug($key);

                    if (array_is_list($row)) {
                        $idx = $colMap[$slug] ?? null;
                        $value = $idx !== null ? ($row[$idx] ?? null) : null;
                    } else {
                        $value = $row[$slug] ?? null;
                    }

                    if (filled($value)) {
                        return is_string($value) ? trim($value) : $value;
                    }
                }

                return null;
            };

            $no = $i + 1;

            $posisi = (string) $get('posisi', 'position', 'posisi_pekerjaan');
            $kategori = (string) $get('kategori', 'category');
            $lokasi = (string) $get('lokasi', 'location', 'kota');
            $tipe = (string) $get('tipe_pekerjaan', 'tipe', 'type');
            $tipeKerja = (string) $get('tipe_kerja', 'mode');
            $deskripsi = (string) $get('deskripsi', 'description');
            $syarat = (string) $get('syarat', 'requirements', 'persyaratan');
            $gaji = (string) $get('gaji', 'salary');
            $salaryMinRaw = $get('gaji_min', 'salary_min');
            $salaryMaxRaw = $get('gaji_max', 'salary_max');
            $salaryMin = ctype_digit((string) $salaryMinRaw) ? (int) $salaryMinRaw : null;
            $salaryMax = ctype_digit((string) $salaryMaxRaw) ? (int) $salaryMaxRaw : null;

            if (mb_strlen($posisi) < 3) {
                $errors[] = "Baris {$no}: posisi wajib diisi.";
                continue;
            }

            $cat = $catByName->get(Str::slug($kategori));

            if (! $cat) {
                $errors[] = "Baris {$no}: kategori '{$kategori}' tidak dikenal.";
                continue;
            }

            if (! in_array($lokasi, $validKotas, true)) {
                $errors[] = "Baris {$no}: lokasi '{$lokasi}' bukan kota/kabupaten di Kaltim.";
                continue;
            }

            if (! in_array($tipe, ['Full Time', 'Part Time', 'Freelance', 'Magang'], true)) {
                $tipe = 'Full Time';
            }

            if (! in_array($tipeKerja, ['Onsite', 'Hybrid', 'Remote'], true)) {
                $tipeKerja = 'Onsite';
            }

            if (mb_strlen($deskripsi) < 30) {
                $errors[] = "Baris {$no}: deskripsi minimal 30 karakter.";
                continue;
            }

            $slug = Str::slug($profile->nama_usaha . '-' . $posisi . '-' . Str::lower(Str::random(6)));

            JobListing::create([
                'user_id'             => auth()->id(),
                'business_profile_id' => $profile->id,
                'category_id'         => $cat->id,
                'nama_usaha'          => $profile->nama_usaha,
                'posisi'              => $posisi,
                'slug'                => $slug,
                'deskripsi'           => $deskripsi,
                'syarat'              => $syarat ?: null,
                'lokasi'              => $lokasi,
                'tipe_pekerjaan'      => $tipe,
                'tipe_kerja'          => $tipeKerja,
                'pendidikan'          => $get('pendidikan'),
                'pengalaman'          => $get('pengalaman'),
                'salary_min'          => $salaryMin,
                'salary_max'          => $salaryMax,
                'gaji'                => $gaji ?: null,
                'nomor_wa'            => auth()->user()->phone ?: $profile->no_hp,
                'status'              => 'pending',
                'is_premium'          => false,
            ]);

            $ok++;
        }

        $msg = "Bulk posting: {$ok} loker valid masuk antrean moderasi admin.";

        return back()->with($errors ? 'error' : 'success', $errors
            ? $msg . ' Gagal: ' . implode(' | ', array_slice($errors, 0, 6)) . (count($errors) > 6 ? ' | …' : '')
            : $msg);
    }

    private function looksLikeHeader(array $row): bool
    {
        $keys = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $row);
        $haystack = implode(' ', $keys);

        return str_contains($haystack, 'posisi') || str_contains($haystack, 'position')
            || str_contains($haystack, 'kategori') || str_contains($haystack, 'category');
    }
}
