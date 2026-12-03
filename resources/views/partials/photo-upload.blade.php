{{-- Input foto participant + pratinjau. Parameter opsional: $participant (saat edit, untuk foto saat ini). --}}
@php
    $currentPhoto = isset($participant) && $participant ? $participant->avatar_url : asset(\App\Models\Participant::DEFAULT_AVATAR);
@endphp
<div class="kk-upload @error('photo') is-invalid @enderror">
    <img id="photo-preview" class="kk-photo kk-photo-lg" src="{{ $currentPhoto }}" data-default="{{ $currentPhoto }}"
         alt="Pratinjau foto" width="72" height="72">
    <div class="kk-upload-body">
        <input id="photo" name="photo" type="file"
               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
               class="form-control @error('photo') is-invalid @enderror">
        <div class="form-text">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
        @error('photo')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                var input = document.getElementById('photo');
                var preview = document.getElementById('photo-preview');
                if (!input || !preview) return;

                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    preview.src = file && file.type.indexOf('image/') === 0
                        ? URL.createObjectURL(file)
                        : preview.getAttribute('data-default');
                });
            })();
        </script>
    @endpush
@endonce
