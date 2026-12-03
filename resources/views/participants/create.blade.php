@extends('layouts.app')

@section('title', 'Tambah Participant')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 mb-3 fw-bold">Tambah Participant</h1>

        {{-- novalidate: validasi browser dimatikan agar validasi server bisa diuji. --}}
        {{-- enctype multipart/form-data wajib untuk upload foto. --}}
        <form method="POST" action="{{ route('participants.store') }}" enctype="multipart/form-data"
              class="form-glass p-4 p-md-5" novalidate>
            @csrf

            @include('participants._form', ['participant' => null])

            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-accent" type="submit">Simpan Participant</button>
                <a class="btn btn-outline-secondary" href="{{ route('participants.index') }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
