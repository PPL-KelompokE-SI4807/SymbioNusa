<?php

namespace App\Services\Inspector;

use App\Models\Inspection;
use App\Models\InspectionResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pengelola penyimpanan dan pembersihan berkas lampiran verifikasi mutu di disk privat.
 */
class InspectionAttachmentStorage
{
    /**
     * Menyimpan satu berkas lampiran ke disk privat; batalkan transaksi dengan pesan yang jelas bila gagal.
     *
     * @throws ValidationException
     */
    public function store(
        Inspection $inspection,
        UploadedFile $file,
        string $errorField,
        string $label
    ): string {
        try {
            $storedPath = Storage::disk('local')->putFile(
                "inspections/{$inspection->id_inspection}",
                $file
            );
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                $errorField => ["Gagal menyimpan {$label}. Silakan coba unggah kembali."],
            ]);
        }

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages([
                $errorField => ["Gagal menyimpan {$label}. Silakan coba unggah kembali."],
            ]);
        }

        return $storedPath;
    }

    /**
     * Mengumpulkan seluruh path lampiran yang masih aktif direferensikan oleh laporan mutu.
     *
     * @return list<string>
     */
    public function collectResultPaths(InspectionResult $result): array
    {
        $paths = [];
        if (is_string($result->lampiran_url) && $result->lampiran_url !== '') {
            $paths[] = $result->lampiran_url;
        }

        $items = is_array($result->parameter_uji['items'] ?? null) ? $result->parameter_uji['items'] : [];
        foreach ($items as $item) {
            if (is_array($item) && is_string($item['lampiran_url'] ?? null) && $item['lampiran_url'] !== '') {
                $paths[] = $item['lampiran_url'];
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Menghapus daftar berkas lampiran dari disk privat secara aman.
     *
     * @param  list<string>  $paths
     */
    public function deletePaths(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if ($path === '') {
                continue;
            }

            try {
                if (Storage::disk('local')->exists($path)) {
                    Storage::disk('local')->delete($path);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
