@extends('layouts.app')

@section('title', 'Kelola Participant')

@section('content')
<div class="kk-page-head">
    <div>
        <h1>Kelola Participant</h1>
        <p>Admin dan Operator dapat menambah dan memperbarui participant. Aksi delete hanya tersedia untuk Admin.</p>
    </div>
    <a href="{{ route('participants.create') }}" class="btn btn-accent">+ Tambah Participant</a>
</div>

<form method="GET" action="{{ route('participants.index') }}" class="row g-2 mb-3">
    <div class="col-md-9">
        <label for="participant-search" class="visually-hidden">Cari participant</label>
        <input id="participant-search" type="search" name="q" value="{{ $search }}"
               class="form-control" placeholder="Cari nama, email, atau no. HP" autocomplete="off">
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-accent" type="submit">Cari</button>
        <a href="{{ route('participants.index') }}" class="btn btn-ghost">Reset</a>
    </div>
</form>

<div class="kk-panel p-0">
    <div class="table-responsive">
        <table class="table kk-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Participant</th>
                    <th>No. HP</th>
                    <th class="text-center">Course</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($participants as $participant)
                    <tr>
                        <td>
                            <div class="kk-person">
                                @include('partials.participant-photo', ['participant' => $participant, 'size' => 'sm'])
                                <div>
                                    <strong>{{ $participant->name }}</strong>
                                    <small>{{ $participant->email }}</small>
                                </div>
                            </div>
                        </td>
                        <td>{{ $participant->phone ?: '-' }}</td>
                        <td class="text-center">{{ $participant->enrollments_count }}</td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap justify-content-end">
                                <a href="{{ route('participants.show', $participant) }}" class="btn btn-sm btn-soft">Detail</a>
                                <a href="{{ route('participants.edit', $participant) }}" class="btn btn-sm btn-soft">Edit</a>
                                @can('delete-participant')
                                    <form method="POST" action="{{ route('participants.destroy', $participant) }}"
                                          onsubmit="return confirm('Hapus participant ini? Data enrollment participant ini ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-soft-danger">Hapus</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">
                            Tidak ada participant yang sesuai pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="kk-result-foot">
        <p class="kk-result-meta mb-0">
            @if ($participants->total() > 0)
                Menampilkan <strong>{{ $participants->firstItem() }}</strong> sampai <strong>{{ $participants->lastItem() }}</strong> dari <strong>{{ $participants->total() }}</strong> participant
            @else
                0 participant ditemukan
            @endif
        </p>
        {{ $participants->links() }}
    </div>
</div>
@endsection
