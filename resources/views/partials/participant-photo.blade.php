{{-- Foto participant bulat; jika belum ada foto otomatis memakai default avatar.
     Pakai: @include('partials.participant-photo', ['participant' => $p, 'size' => 'sm']) --}}
<img src="{{ $participant->photo_url }}"
     alt="Foto {{ $participant->name }}"
     class="kk-photo kk-photo-{{ $size ?? 'sm' }}"
     loading="lazy">
