<?php

/**
 * [TC-PBI28-007] Skrip bantu simulasi tanggapan bersamaan. BUKAN test case.
 *
 * Dijalankan sebagai proses PHP terpisah oleh TC_PBI28_007_Test. Skrip ini berperan sebagai "proses lain":
 * MENOLAK pengajuan pembatalan atas nama penanggap lewat AgreementCancellationService, lalu MENAHAN transaksinya
 * selama beberapa detik. Selama ditahan, baris kesepakatan dan pengajuan terkunci (lockForUpdate), sehingga
 * tanggapan "Setujui" yang dikirim dari browser harus menunggu, lalu membaca pengajuan yang sudah Ditolak.
 *
 * Argumen: <base_path> <agreement_id> <user_id> <cancellation_id> <catatan> <file_penanda> <detik_tahan>
 */

[, $basePath, $agreementId, $userId, $cancellationId, $catatan, $penanda, $detik] = $argv;

require $basePath.'/vendor/autoload.php';
$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

Illuminate\Support\Facades\DB::transaction(function () use ($agreementId, $userId, $cancellationId, $catatan, $penanda, $detik) {
    app(App\Services\AgreementCancellationService::class)->reject(
        App\Models\User::findOrFail((int) $userId),
        App\Models\Agreement::findOrFail((int) $agreementId),
        $catatan,
        App\Models\AgreementCancellation::findOrFail((int) $cancellationId),
    );

    // Beri tahu test bahwa tanggapan Tolak sudah tertulis dan baris kesepakatan sedang terkunci.
    file_put_contents($penanda, 'terkunci');
    sleep((int) $detik);
});

echo 'selesai';
