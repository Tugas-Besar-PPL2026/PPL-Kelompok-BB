<?php

namespace App\Services;

use App\Models\Agreement;
use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * [PBI-31 / PBI-32] Penyimpanan dan unduhan berkas hasil pekerjaan di disk privat.
 * Dipakai SubmissionService (menyimpan berkas saat penyerahan) dan controller kandidat/UMKM (mengunduh berkas).
 */
class SubmissionFileService
{
    /** Disk privat (storage/app/private). Berkas hanya dapat diunduh lewat route yang diotorisasi. */
    public const DISK = 'local';

    public const DIRECTORY = 'submissions';

    /** Jenis berkas yang dibuka di browser; jenis lain (ZIP) diunduh. */
    public const INLINE_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

    /**
     * BR-31-12: simpan berkas ke submissions/{agreement_id}/v{versi}/{slug-nama-asli}.{ext} di disk privat.
     * Berkas yang sudah ada tidak pernah ditimpa.
     */
    public function storeFile(Agreement $agreement, int $version, UploadedFile $file): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'hasil-pekerjaan';
        $directory = self::DIRECTORY.'/'.$agreement->getKey().'/v'.$version;
        // Sisakan ruang untuk garis miring, akhiran unik dan ekstensi di kolom VARCHAR(255).
        $maxBase = 255 - strlen($directory) - strlen($extension) - 9;
        $base = rtrim(mb_strcut($base, 0, $maxBase, 'UTF-8'), '-');
        $name = $base.'.'.$extension;

        while (Storage::disk(self::DISK)->exists($directory.'/'.$name)) {
            $name = $base.'-'.Str::lower(Str::random(6)).'.'.$extension;
        }

        $path = $file->storeAs($directory, $name, self::DISK);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Berkas hasil pekerjaan gagal ditulis ke penyimpanan.');
        }

        return $path;
    }

    /**
     * Lokasi berkas sebuah versi di disk privat, atau null bila versi tanpa berkas / berkas tidak ditemukan.
     *
     * @return array{disk: string, path: string, name: string, size: int, mime: string}|null
     */
    public function locateFile(Submission $submission): ?array
    {
        $path = (string) $submission->file_path;
        $folder = self::DIRECTORY.'/'.$submission->agreement_id.'/v'.$submission->version_number;
        if ($path !== $folder.'/'.basename($path) || str_contains($path, '\\')
            || str_contains($path, '..') || in_array(basename($path), ['', '.'], true)) {
            return null;
        }

        $disk = Storage::disk(self::DISK);
        if (! $disk->fileExists($path)) {
            return null;
        }

        return [
            'disk' => self::DISK,
            'path' => $path,
            'name' => basename($path),
            'size' => (int) $disk->size($path),
            'mime' => (string) ($disk->mimeType($path) ?: ''),
        ];
    }

    /**
     * Respons unduhan berkas sebuah versi.
     * PDF/JPG/PNG dibuka di browser, jenis lain (ZIP) diunduh; selalu dengan X-Content-Type-Options: nosniff.
     *
     * @param  array{disk: string, path: string, name: string, size: int, mime: string}  $file  hasil locateFile()
     */
    public function fileResponse(array $file): StreamedResponse
    {
        $disk = Storage::disk($file['disk']);
        $headers = ['X-Content-Type-Options' => 'nosniff'];

        return in_array($file['mime'], self::INLINE_MIMES, true)
            ? $disk->response($file['path'], $file['name'], $headers)
            : $disk->download($file['path'], $file['name'], $headers);
    }

    /**
     * Berkas sebuah versi, atau halaman "berkas tidak ditemukan" (404) dengan tombol kembali.
     * Dipakai route unduh kandidat (PBI-31) dan UMKM (PBI-32).
     *
     * @param  array{url: string, label: string}  $back  tujuan tombol kembali
     */
    public function downloadOrMissing(Submission $submission, array $back): Response
    {
        $file = $this->locateFile($submission);

        if ($file === null) {
            return response()->view('kandidat.kesepakatan.berkas-tidak-ditemukan', [
                'backUrl' => $back['url'],
                'backLabel' => $back['label'],
            ], 404);
        }

        return $this->fileResponse($file);
    }

    /** Menghapus berkas yang sudah tersimpan saat penyerahan gagal disimpan. */
    public function discardFile(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            Storage::disk(self::DISK)->delete($path);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
