<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Aturan data Participant yang dipakai bersama oleh:
 *  - form staff (tambah / edit Participant)
 *  - form pendaftaran publik (Visitor)
 * Validasi selalu dijalankan di server; atribut HTML "required" hanya pelengkap.
 */
abstract class ParticipantFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Rapikan input sebelum divalidasi: email huruf kecil tanpa spasi pinggir. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
            'phone' => is_string($this->input('phone')) ? trim($this->input('phone')) : $this->input('phone'),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    protected function participantRules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            // Rancangan: No. HP OPSIONAL, tetapi bila diisi formatnya harus angka (boleh + - spasi ( )).
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            // Foto OPSIONAL. "image" menolak file non-gambar, "mimes" membatasi ke 4 format, maksimal 2 MB.
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 120 karakter.',
            'email.unique' => 'Email sudah terdaftar sebagai participant.',
            'phone.regex' => 'No. HP hanya boleh berisi angka, spasi, tanda + - ( ) dan 8-20 karakter.',
            'photo.file' => 'Foto harus berupa file.',
            'photo.image' => 'File yang diunggah harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
        ];
    }
}
