<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * [PBI-29] Dilempar ProgressUpdateService saat laporan progres tidak dapat disimpan:
 * kesepakatan tidak aktif, persentase lebih kecil dari laporan terakhir, atau penyimpanan database gagal.
 * Pesannya sudah berbahasa Indonesia dan aman langsung ditampilkan kepada kandidat.
 */
class ProgressUpdateNotAllowedException extends RuntimeException
{
}
