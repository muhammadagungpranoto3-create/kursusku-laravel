@extends('layouts.app')

@section('title', 'Edit Participant')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 mb-0 fw-bold">Edit Participant</h1>
            <a href="{{ route('participants.show', $participant) }}" class="btn btn-outline-secondary">Batal</a>
        </div>

        <form method="POST" action="{{ route('participants.update', $participant) }}" enctype="multipart/form-data"
              class="form-glass p-4 p-md-5" novalidate>
            @csrf
            @method('PUT')

            @include('participants._form', ['participant' => $participant])

            <div class="d-flex gap-2 mt-2">
                <button class="btn btn-accent" type="submit">Simpan Perubahan</button>
                <a class="btn btn-outline-secondary" href="{{ route('participants.show', $participant) }}">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
