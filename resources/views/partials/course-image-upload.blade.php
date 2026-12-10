{{-- UAS 16 - input foto course + pratinjau. Parameter opsional: $course (saat edit). --}}
@php
    $currentImage = isset($course) && $course ? $course->image_url : asset('images/default-course.svg');
    $defaultImage = asset('images/default-course.svg');
@endphp
<div class="kk-upload @error('image') is-invalid @enderror">
    <img id="image-preview" class="kk-course-preview" src="{{ $currentImage }}" data-default="{{ $currentImage }}"
         alt="Pratinjau foto course" width="160" height="100">
    <div class="kk-upload-body">
        <input id="image" name="image" type="file"
               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
               class="form-control @error('image') is-invalid @enderror">
        <div class="form-text">JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.@if (isset($course) && $course?->hasImage()) Kosongkan jika tidak ingin mengganti foto.@endif</div>
        @error('image')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror

        @if (isset($course) && $course?->hasImage())
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="remove_image" id="remove_image" value="1" @checked(old('remove_image'))>
                <label class="form-check-label" for="remove_image">Hapus foto saat ini</label>
            </div>
        @endif
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function () {
                var input = document.getElementById('image');
                var preview = document.getElementById('image-preview');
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
