@extends('layouts.app')

@section('title', 'Pendaftaran Course - KursusKu')

@section('content')
<div class="kk-page-head">
    <div>
        <h1>Pendaftaran Course</h1>
        <p>Isi data diri dan pilih course yang sedang dibuka. Tidak perlu login.</p>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-6">
        {{-- novalidate: validasi browser dimatikan agar validasi SERVER yang diuji. --}}
        {{-- enctype multipart/form-data wajib untuk upload foto. --}}
        <form method="POST" action="{{ route('registration.store') }}" enctype="multipart/form-data"
              class="kk-panel p-4" novalidate>
            @csrf

            <div class="mb-3">
                <label class="form-label" for="course_id">Course</label>
                <select name="course_id" id="course_id"
                        class="form-select @error('course_id') is-invalid @enderror">
                    <option value="">-- Pilih Course --</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected($selectedCourse == $course->id)>
                            {{ $course->code }} - {{ $course->name }} (sisa {{ max(0, $course->quota - $course->enrollments_count) }} kursi)
                        </option>
                    @endforeach
                </select>
                @error('course_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                @if ($courses->isEmpty())
                    <div class="form-text">Belum ada course yang dibuka untuk pendaftaran.</div>
                @endif
            </div>

            <div class="mb-3">
                <label class="form-label" for="name">Nama</label>
                <input id="name" name="name" maxlength="100" autocomplete="name"
                       value="{{ old('name') }}"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input id="email" type="email" name="email" maxlength="120" autocomplete="email"
                       value="{{ old('email') }}"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="phone">No. HP <span class="kk-muted">(opsional)</span></label>
                <input id="phone" name="phone" maxlength="20" placeholder="08xxxxxxxxxx" autocomplete="tel"
                       value="{{ old('phone') }}"
                       class="form-control @error('phone') is-invalid @enderror">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label class="form-label" for="photo">Foto <span class="kk-muted">(opsional)</span></label>
                <div class="kk-upload">
                    <img id="photo-preview" src="{{ asset('images/default-avatar.svg') }}" alt="Pratinjau foto" class="kk-photo kk-photo-lg">
                    <div class="flex-grow-1">
                        <input id="photo" type="file" name="photo"
                               accept="image/jpeg,image/png,image/webp"
                               data-photo-preview="#photo-preview"
                               class="form-control @error('photo') is-invalid @enderror">
                        @error('photo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-accent">Daftar</button>
                <a href="{{ route('home') }}" class="btn btn-ghost">Batal</a>
            </div>
            <p class="form-text mt-3 mb-0">Jika email Anda sudah pernah terdata, data peserta yang lama akan digunakan. Satu email hanya bisa mendaftar sekali pada course yang sama.</p>
        </form>
    </div>

    <div class="col-lg-6">
        <aside class="kk-ticket is-empty" id="ticket" aria-live="polite">
            <div class="kk-ticket-top">
                <span class="kk-ticket-code" id="ticket-code">Belum dipilih</span>
                <h2 id="ticket-name">Pilih kursus untuk melihat tiketnya</h2>
                <p id="ticket-desc">Jadwal mulai, biaya, dan sisa kursi akan tampil di sini.</p>
            </div>

            <div class="kk-ticket-tear" aria-hidden="true"></div>

            <div class="kk-ticket-body">
                <dl>
                    <div><dt>Peserta</dt><dd id="ticket-participant">-</dd></div>
                    <div><dt>Mulai</dt><dd id="ticket-date">-</dd></div>
                    <div><dt>Biaya</dt><dd id="ticket-fee">-</dd></div>
                    <div><dt>Status</dt><dd id="ticket-status">-</dd></div>
                </dl>

                <div class="kk-meter" id="ticket-meter">
                    <div class="kk-meter-bar"><span style="width: 0%"></span></div>
                    <small id="ticket-seats">Sisa kursi tampil setelah kursus dipilih.</small>
                </div>
            </div>
        </aside>
    </div>
</div>
@endsection
