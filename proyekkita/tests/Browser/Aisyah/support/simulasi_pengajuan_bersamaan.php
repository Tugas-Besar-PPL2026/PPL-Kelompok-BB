<?php

/**
 * [TC-PBI27-010] Skrip bantu simulasi request bersamaan. BUKAN test case.
 *
 * Dijalankan sebagai proses PHP terpisah oleh TC_PBI27_010_Test. Skrip ini berperan sebagai "proses lain":
 * mengajukan pembatalan atas nama kandidat lewat AgreementCancellationService, lalu MENAHAN transaksinya
 * selama beberapa detik. Selama ditahan, baris kesepakatan terkunci (lockForUpdate), sehingga pengajuan UMKM
 * yang dikirim dari browser harus menunggu, lalu membaca pengajuan kandidat yang sudah tersimpan.
 *
 * Argumen: <base_path> <agreement_id> <user_id> <alasan> <file_penanda> <detik_tahan>
 */

[, $basePath, $agreementId, $userId, $alasan, $penanda, $detik] = $argv;

require $basePath.'/vendor/autoload.php';
$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

Illuminate\Support\Facades\DB::transaction(function () use ($agreementId, $userId, $alasan, $penanda, $detik) {
    app(App\Services\AgreementCancellationService::class)->request(
        App\Models\User::findOrFail((int) $userId),
        App\Models\Agreement::findOrFail((int) $agreementId),
        $alasan,
    );

    // Beri tahu test bahwa pengajuan kandidat sudah tertulis dan baris kesepakatan sedang terkunci.
    file_put_contents($penanda, 'terkunci');
    sleep((int) $detik);
});

echo 'selesai';
