<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi form pendaftaran publik (Visitor tanpa login).
 * Semua aturan dijalankan di SERVER, bukan hanya atribut "required" di HTML.
 */
class PublicRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // form publik, siapa saja boleh
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        return [
            // Hanya course berstatus "open" yang boleh didaftar.
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('status', 'open')],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            // Rancangan: No. HP opsional, tetapi jika diisi formatnya harus benar.
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Pilih course terlebih dahulu.',
            'course_id.integer' => 'Course tidak valid.',
            'course_id.exists' => 'Course tidak ditemukan atau pendaftarannya belum dibuka / sudah ditutup.',
            'name.required' => 'Nama wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'phone.regex' => 'No. HP hanya boleh angka, spasi, +, -, dan tanda kurung (8-20 karakter).',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
            'photo.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak melebihi 2 MB.',
        ];
    }
}
