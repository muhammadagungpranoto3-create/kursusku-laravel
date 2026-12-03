{{-- Form akun staff. Parameter: $action, $method (POST|PUT), $account (opsional, saat edit). --}}
@php
    $editing = isset($account) && $account;
    $isSelf = $editing && $account->id === auth()->id();
@endphp
<form method="POST" action="{{ $action }}" class="kk-panel p-4" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label kk-required" for="name">Nama lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $editing ? $account->name : '') }}"
                   class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label kk-required" for="username">Username</label>
            <input id="username" name="username" type="text" value="{{ old('username', $editing ? $account->username : '') }}"
                   class="form-control @error('username') is-invalid @enderror">
            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label kk-required" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $editing ? $account->email : '') }}"
                   class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">No. telepon <span class="kk-note">(opsional)</span></label>
            <input id="phone" name="phone" type="text" placeholder="08xxxxxxxxxx" value="{{ old('phone', $editing ? $account->phone : '') }}"
                   class="form-control @error('phone') is-invalid @enderror">
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-6">
            <label class="form-label kk-required" for="role">Role</label>
            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" @disabled($isSelf)>
                @foreach (\App\Models\User::ROLES as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $editing ? $account->role : \App\Models\User::ROLE_OPERATOR) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            {{-- Select yang disabled tidak ikut terkirim, jadi nilai aslinya dikirim lewat input tersembunyi. --}}
            @if ($isSelf)
                <input type="hidden" name="role" value="{{ $account->role }}">
                <div class="form-text">Role akun sendiri tidak dapat diubah.</div>
            @endif
            @error('role')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6"></div>

        <div class="col-md-6">
            <label class="form-label {{ $editing ? '' : 'kk-required' }}" for="password">
                {{ $editing ? 'Password baru' : 'Password' }} @if ($editing)<span class="kk-note">(kosongkan jika tidak diubah)</span>@endif
            </label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                   class="form-control @error('password') is-invalid @enderror">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password_confirmation">Konfirmasi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="form-control">
        </div>
    </div>

    <div class="form-check mt-3">
        <input class="form-check-input kk-check" type="checkbox" name="is_active" id="is_active" value="1"
               @checked(old('is_active', $editing ? $account->is_active : true)) @disabled($isSelf)>
        <label class="form-check-label" for="is_active">Akun aktif (boleh login)</label>
        @if ($isSelf)
            <input type="hidden" name="is_active" value="1">
        @endif
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-accent">{{ $editing ? 'Simpan Perubahan' : 'Simpan Akun' }}</button>
        <a href="{{ $editing ? route('admin.users.show', $account) : route('admin.users.index') }}" class="btn btn-ghost">Batal</a>
    </div>
</form>
