@extends('layouts.app')

@section('title', 'Detail Participant')

@section('content')
<div class="kk-page-head">
    <div class="d-flex align-items-center gap-3">
        @include('partials.participant-photo', ['participant' => $participant, 'size' => 'lg'])
        <div>
            <h1>{{ $participant->name }}</h1>
            <p>{{ $participant->email }}</p>
        </div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('participants.index') }}" class="btn btn-ghost">Kembali</a>
        <a href="{{ route('participants.edit', $participant) }}" class="btn btn-accent">Edit</a>
        @can('delete-participant')
            <form method="POST" action="{{ route('participants.destroy', $participant) }}"
                  onsubmit="return confirm('Hapus participant ini? Data enrollment participant ini ikut terhapus.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-soft-danger">Hapus</button>
            </form>
        @endcan
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="kk-panel h-100">
            <h2 class="kk-panel-title">Informasi participant</h2>
            <dl class="kk-detail">
                <div><dt>Nama</dt><dd>{{ $participant->name }}</dd></div>
                <div><dt>Email</dt><dd>{{ $participant->email }}</dd></div>
                <div><dt>No. HP</dt><dd>{{ $participant->phone ?: '-' }}</dd></div>
                <div><dt>Foto</dt><dd>{{ $participant->hasPhoto() ? 'Ada' : 'Belum ada (default avatar)' }}</dd></div>
                <div><dt>Terdaftar sejak</dt><dd>{{ $participant->created_at?->format('d-m-Y') }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="kk-panel h-100">
            <h2 class="kk-panel-title">Course yang diikuti</h2>
            <ul class="kk-people">
                @forelse ($participant->enrollments as $enrollment)
                    <li>
                        <span class="kk-avatar">{{ mb_strtoupper(mb_substr($enrollment->course->code, 0, 1)) }}</span>
                        <div>
                            <a class="kk-link" href="{{ route('courses.show', $enrollment->course) }}"><strong>{{ $enrollment->course->name }}</strong></a>
                            <small>{{ $enrollment->course->code }} &middot; {{ $enrollment->status === 'registered' ? 'Terdaftar' : ucfirst($enrollment->status) }}</small>
                        </div>
                    </li>
                @empty
                    <li class="kk-people-empty">Belum mengikuti course apa pun.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
