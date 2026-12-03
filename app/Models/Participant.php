<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Participant extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'photo',
    ];

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'enrollments')
            ->withPivot('status')
            ->withTimestamps();
    }

    /**
     * URL foto participant. Jika belum punya foto (atau file-nya hilang)
     * dipakai default avatar: public/images/default-avatar.svg.
     * Nama file foto selalu baru setiap upload, jadi foto yang diganti langsung tampil.
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->photo && Storage::disk('public')->exists($this->photo)) {
                return asset('storage/'.$this->photo);
            }

            return asset('images/default-avatar.svg');
        });
    }

    public function hasPhoto(): bool
    {
        return $this->photo && Storage::disk('public')->exists($this->photo);
    }

    /** Simpan upload ke storage/app/public/participants (nama acak, ekstensi dari isi file). */
    public static function storePhoto(UploadedFile $file): string
    {
        return $file->store('participants', 'public');
    }

    /** Hapus file foto lama dari disk (aman dipanggil dengan null). */
    public static function deletePhotoFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
