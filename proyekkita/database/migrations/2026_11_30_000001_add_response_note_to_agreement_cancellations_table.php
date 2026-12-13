<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [PBI-28] Menyimpan catatan tanggapan pihak lain atas permintaan pembatalan kesepakatan (mockup 4.5.27).
 * Hanya menambah satu kolom boleh kosong; data lama tetap utuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agreement_cancellations', function (Blueprint $table) {
            $table->text('response_note')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('agreement_cancellations', function (Blueprint $table) {
            $table->dropColumn('response_note');
        });
    }
};
