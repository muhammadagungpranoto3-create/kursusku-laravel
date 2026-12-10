<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Course extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'image',
        'fee',
        'quota',
        'start_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(Participant::class, 'enrollments')
            ->withPivot('status')
            ->withTimestamps();
    }

    /**
     * UAS Project Akhir 16 - URL foto course.
     * Jika belum punya foto (atau file-nya hilang) dipakai gambar pengganti
     * public/images/default-course.svg, jadi tidak pernah muncul ikon gambar rusak.
     * Nama file selalu baru setiap upload, sehingga foto yang diganti langsung tampil.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->hasImage()) {
                return asset('storage/'.$this->image);
            }

            return asset('images/default-course.svg');
        });
    }

    public function hasImage(): bool
    {
        return $this->image && Storage::disk('public')->exists($this->image);
    }

    /** Simpan upload ke storage/app/public/courses (nama acak, ekstensi dari isi file). */
    public static function storeImage(UploadedFile $file): string
    {
        return $file->store('courses', 'public');
    }

    /** Hapus file foto dari disk (aman dipanggil dengan null). */
    public static function deleteImageFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Label singkat untuk Audit Log, contoh "AJX-01 - Ajax belajar". */
    public function logLabel(): string
    {
        return $this->code.' - '.$this->name;
    }
}
