{{-- Form bersama tambah & edit Participant. $participant = null saat tambah. --}}
@php $isEdit = isset($participant) && $participant; @endphp

<div class="mb-3">
    <label class="form-label" for="name">Nama</label>
    <input id="name" name="name" maxlength="100"
           value="{{ old('name', $participant->name ?? '') }}"
           class="form-control @error('name') is-invalid @enderror">
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input id="email" type="email" name="email" maxlength="120"
           value="{{ old('email', $participant->email ?? '') }}"
           class="form-control @error('email') is-invalid @enderror">
    @error('email')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="phone">No. HP <span class="kk-muted">(opsional)</span></label>
    <input id="phone" name="phone" maxlength="20" placeholder="08xxxxxxxxxx"
           value="{{ old('phone', $participant->phone ?? '') }}"
           class="form-control @error('phone') is-invalid @enderror">
    @error('phone')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label class="form-label" for="photo">Foto Participant <span class="kk-muted">(opsional)</span></label>
    <div class="kk-upload">
        @if ($isEdit)
            <img id="photo-preview" src="{{ $participant->photo_url }}" alt="Foto saat ini" class="kk-photo kk-photo-lg">
        @else
            <img id="photo-preview" src="{{ asset('images/default-avatar.svg') }}" alt="Pratinjau foto" class="kk-photo kk-photo-lg">
        @endif
        <div class="flex-grow-1">
            <input id="photo" type="file" name="photo"
                   accept="image/jpeg,image/png,image/webp"
                   data-photo-preview="#photo-preview"
                   class="form-control @error('photo') is-invalid @enderror">
            @error('photo')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>

            @if ($isEdit && $participant->hasPhoto())
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1"
                           @checked(old('remove_photo'))>
                    <label class="form-check-label" for="remove_photo">Hapus foto (kembali ke default avatar)</label>
                </div>
            @endif
        </div>
    </div>
</div>
