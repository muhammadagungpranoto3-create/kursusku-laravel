@extends('layouts.app')

@section('title', 'Akses Ditolak')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <section class="kk-panel p-4 p-md-5 text-center">
            <div class="kk-error-code">403</div>
            <h1 class="h3 mt-3">Akses ditolak</h1>
            <p class="kk-muted mb-4">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau aksi ini.' }}</p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-accent">Kembali ke Dashboard</a>
                @else
                    <a href="{{ route('home') }}" class="btn btn-accent">Ke Beranda</a>
                    <a href="{{ route('login') }}" class="btn btn-ghost">Masuk Staff</a>
                @endauth
            </div>
        </section>
    </div>
</div>
@endsection
