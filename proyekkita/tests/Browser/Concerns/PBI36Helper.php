<?php

namespace Tests\Browser\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;

/** Konfigurasi, data uji, dan helper bersama untuk PBI-36. */
trait PBI36Helper
{
    private const URL_HALAMAN = '/kandidat/kesepakatan/%d/pembayaran'; // %d = agreement_id
    private const URL_LAPOR = '/kandidat/pembayaran/%d/laporkan';      // %d = payment_id
    private const METODE_LAPOR = 'PATCH';
    private const FIELD_CATATAN = 'candidate_note';

    private const ROLE_KANDIDAT = 'kandidat';
    private const ROLE_UMKM = 'umkm';

    private const STATUS_MENUNGGU = 'paid';
    private const STATUS_DILAPORKAN = 'reported';
    private const STATUS_DIKONFIRMASI = 'confirmed';

    private const PESAN_SUKSES = 'Laporan berhasil dikirim';
    private const MAKS_CATATAN = 500;

    private const CATATAN = 'Dana belum masuk ke rekening hingga saat ini';
    private const REFERENSI = 'TRX-BCA-0112-778201';

    private array $data;

    // ---------- Helper alur ----------

    private function urlDetail(): string
    {
        return sprintf(self::URL_HALAMAN, $this->data['agreement']).'?tinjau='.$this->data['payment'];
    }

    private function bukaHalaman(Browser $browser): Browser
    {
        return $browser->loginAs($this->data['kandidat'])
            ->visit($this->urlDetail())
            ->assertPresent('@detail-pembayaran');
    }

    private function lapor(Browser $browser, string $catatan): Browser
    {
        $this->bukaHalaman($browser)->assertPresent('@form-laporan');

        // Lepas maxlength supaya validasi server ikut teruji
        $browser->script("
            document.querySelector('[dusk=\"catatan-laporan-input\"]').removeAttribute('maxlength');
        ");

        if ($catatan !== '') {
            $browser->type('@catatan-laporan-input', $catatan);
        }

        return $browser->click('@tombol-laporkan');
    }

    /** Mengirim request lapor langsung dari browser, mengembalikan status HTTP. */
    private function kirimPaksa(Browser $browser): int
    {
        $script = <<<'JS'
            const [url, method, body, done] = arguments;
            const cookie = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='));
            fetch(url, {
                method: method,
                redirect: 'manual',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-XSRF-TOKEN': cookie ? decodeURIComponent(cookie.split('=')[1]) : ''
                },
                body: JSON.stringify(body)
            }).then(r => done(r.status));
        JS;

        return (int) $browser->driver->executeAsyncScript($script, [
            sprintf(self::URL_LAPOR, $this->data['payment']),
            self::METODE_LAPOR,
            [self::FIELD_CATATAN => 'Percobaan tidak sah'],
        ]);
    }

    private function cekLaporUlangDitolak(string $status, ?string $catatan): void
    {
        DB::table('payments')->where('id', $this->data['payment'])
            ->update(['status' => $status, 'candidate_note' => $catatan]);

        $this->browse(function (Browser $browser) {
            $this->bukaHalaman($browser)->assertMissing('@tombol-laporkan');

            // status 0 = server membalas dengan redirect
            $this->assertContains($this->kirimPaksa($browser), [0, 403, 409, 422]);
        });

        $this->assertPembayaran($status, $catatan);
    }

    private function cekAksesDitolak(int $userId): void
    {
        $this->browse(function (Browser $browser) use ($userId) {
            $browser->loginAs($userId)
                ->visit($this->urlDetail())
                ->assertDontSee(self::REFERENSI);

            $this->assertContains($this->kirimPaksa($browser), [0, 403, 404]);
        });

        $this->assertPembayaran(self::STATUS_MENUNGGU, null);
    }

    private function assertPembayaran(string $status, ?string $catatan): void
    {
        $this->assertDatabaseHas('payments', [
            'id' => $this->data['payment'],
            'status' => $status,
            'candidate_note' => $catatan,
        ]);
    }

    // ---------- Data uji ----------

    private function insert(string $table, array $values): int
    {
        $values += ['created_at' => now(), 'updated_at' => now()];
        $columns = Schema::getColumns($table);

        // Kolom yang tidak ada di tabel diabaikan
        $values = array_intersect_key($values, array_flip(array_column($columns, 'name')));

        // Isi otomatis kolom wajib yang belum punya nilai
        foreach ($columns as $column) {
            if (array_key_exists($column['name'], $values)
                || $column['nullable']
                || $column['auto_increment']
                || $column['default'] !== null) {
                continue;
            }

            $values[$column['name']] = $this->nilaiOtomatis($column);
        }

        return DB::table($table)->insertGetId($values);
    }

    private function nilaiOtomatis(array $column): mixed
    {
        $type = strtolower($column['type_name']);

        if (in_array($type, ['enum', 'set'])) {
            preg_match("/'([^']*)'/", $column['type'], $match);

            return $match[1];
        }

        return match (true) {
            str_contains($type, 'int'),
            in_array($type, ['decimal', 'float', 'double']) => 1,
            in_array($type, ['date', 'datetime', 'timestamp']) => now(),
            $type === 'json' => '[]',
            default => 'uji',
        };
    }

    private function buatUser(string $name, string $email, string $role): int
    {
        return $this->insert('users', [
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    private function siapkanData(): array
    {
        $umkm = $this->buatUser('Kopi Nusantara', 'umkm@test.id', self::ROLE_UMKM);
        $kandidat = $this->buatUser('Fajar Pratama', 'fajar@test.id', self::ROLE_KANDIDAT);
        $kandidatLain = $this->buatUser('Kandidat Lain', 'lain@test.id', self::ROLE_KANDIDAT);

        $umkmProfile = $this->insert('umkm_profiles', [
            'user_id' => $umkm,
            'business_name' => 'Kopi Nusantara',
            'verification_status' => 'verified',
        ]);

        $profil = $this->insert('candidate_profiles', [
            'user_id' => $kandidat,
            'full_name' => 'Fajar Pratama',
        ]);
        $this->insert('candidate_profiles', [
            'user_id' => $kandidatLain,
            'full_name' => 'Kandidat Lain',
        ]);

        $kategori = $this->insert('categories', ['name' => 'Desain', 'is_active' => true]);

        $project = $this->insert('projects', [
            'umkm_profile_id' => $umkmProfile,
            'category_id' => $kategori,
            'title' => 'Redesain Katalog Digital',
            'application_deadline' => now()->subWeek(),
            'target_completion_date' => now()->addWeek(),
            'quota' => 1,
            'total_compensation' => 1250000,
            'status' => 'published',
        ]);

        $term = $this->insert('payment_terms', [
            'project_id' => $project,
            'term_number' => 1,
            'amount' => 1250000,
        ]);

        $application = $this->insert('applications', [
            'project_id' => $project,
            'candidate_profile_id' => $profil,
            'status' => 'accepted',
        ]);

        $agreement = $this->insert('agreements', [
            'application_id' => $application,
            'deadline' => now()->addWeek(),
            'total_compensation' => 1250000,
            'revision_limit' => 2,
            'status' => 'active',
        ]);

        Storage::disk('public')->put('payments/bukti_uji.jpg', 'dummy');

        $payment = $this->insert('payments', [
            'agreement_id' => $agreement,
            'payment_term_id' => $term,
            'amount' => 1250000,
            'status' => self::STATUS_MENUNGGU,
            'paid_at' => now(),
            'reference_number' => self::REFERENSI,
            'proof_file' => 'payments/bukti_uji.jpg',
        ]);

        return compact('umkm', 'kandidat', 'kandidatLain', 'agreement', 'payment');
    }
}