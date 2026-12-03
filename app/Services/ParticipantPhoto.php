<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Satu-satunya tempat yang menyimpan / menghapus file foto Participant,
 * dipakai oleh form staff dan form pendaftaran publik.
 */
class ParticipantPhoto
{
    public const DISK = 'public';
    public const DIRECTORY = 'participants';

    /** Simpan foto dengan nama acak; mengembalikan path relatif untuk kolom participants.photo. */
    public function store(UploadedFile $file): string
    {
        $path = $file->store(self::DIRECTORY, self::DISK);

        if ($path === false) {
            throw new RuntimeException('Foto gagal disimpan.');
        }

        return $path;
    }

    /** Hapus file lama. Aman dipanggil dengan null atau path yang sudah tidak ada. */
    public function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, self::DIRECTORY.'/')) {
            return;
        }

        Storage::disk(self::DISK)->delete($path);
    }
}
