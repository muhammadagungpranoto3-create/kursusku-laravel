<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * File gambar palsu berisi byte gambar ASLI (PNG / JPEG 1x1 piksel), sehingga tes tidak
 * membutuhkan ekstensi GD. Deteksi tipe file oleh Laravel membaca isi file, bukan namanya.
 */
trait MakesFakeUploads
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private const JPEG_BASE64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';

    protected function fakePng(string $name = 'foto.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_BASE64));
    }

    protected function fakeJpeg(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::JPEG_BASE64));
    }

    /** PNG asli yang dibesarkan sampai $kilobytes (untuk uji batas ukuran 2 MB). */
    protected function fakeLargePng(int $kilobytes = 3000, string $name = 'besar.png'): UploadedFile
    {
        $content = base64_decode(self::PNG_BASE64).str_repeat("\0", $kilobytes * 1024);

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    /** Dokumen PDF: bukan gambar. */
    protected function fakePdf(string $name = 'dokumen.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
    }

    /** File teks yang namanya DIPALSUKAN menjadi .jpg. Harus ditolak karena isinya bukan gambar. */
    protected function fakeTextAsJpg(string $name = 'palsu.jpg'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, 'ini bukan gambar, hanya teks biasa');
    }
}
