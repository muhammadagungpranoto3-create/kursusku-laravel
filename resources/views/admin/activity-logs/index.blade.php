@extends('layouts.app')

@section('title', 'Audit Log Aktivitas Staff')

@section('content')
<div class="kk-page-head">
    <div>
        <p class="kk-dash-eyebrow mb-1">Security &amp; Traceability</p>
        <h1>Audit Log Aktivitas Staff</h1>
        <p>Mencatat siapa melakukan aktivitas, terhadap modul apa, dan kapan.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-ghost">Kembali ke Dashboard</a>
</div>

{{-- Form GET: filter tidak mengubah data, jadi tidak butuh @csrf. --}}
<form method="GET" action="{{ route('admin.activity-logs.index') }}" class="kk-panel p-3 mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label for="f-action" class="form-label mb-1">Action</label>
            <select id="f-action" name="action" class="form-select">
                <option value="">Semua Action</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="f-module" class="form-label mb-1">Module</label>
            <select id="f-module" name="module" class="form-select">
                <option value="">Semua Module</option>
                @foreach ($modules as $module)
                    <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $module }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="f-user" class="form-label mb-1">User</label>
            <select id="f-user" name="user" class="form-select">
                <option value="">Semua Staff</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected((string) ($filters['user'] ?? '') === (string) $member->id)>
                        {{ $member->name }} ({{ ucfirst($member->role) }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label for="f-date" class="form-label mb-1">Tanggal</label>
            <input id="f-date" type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-control">
        </div>
    </div>
    <div class="d-flex gap-2 justify-content-end mt-3">
        <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-ghost">Reset</a>
        <button type="submit" class="btn btn-accent">Filter Log</button>
    </div>
</form>

<div class="kk-panel p-0">
    <div class="table-responsive">
        <table class="table kk-table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Module</th>
                    <th>Record</th>
                    <th>Deskripsi</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="kk-log-time">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="kk-log-user">
                            @if ($log->user)
                                <strong>{{ $log->user->name }}</strong>
                                <small>{{ $log->user->role_label }}</small>
                            @else
                                <strong>{{ $log->module === 'Enrollment' && str_starts_with($log->description, 'Pendaftaran publik') ? 'Visitor' : 'Akun dihapus' }}</strong>
                                <small>tanpa akun staff</small>
                            @endif
                        </td>
                        <td><span class="kk-act kk-act-{{ strtolower($log->action) }}">{{ $log->action }}</span></td>
                        <td>{{ $log->module }}</td>
                        <td>{{ $log->record_id ?? '-' }}</td>
                        <td>{{ $log->description }}</td>
                        <td class="kk-log-ip">{{ $log->ip_address ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            Belum ada aktivitas yang sesuai filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="kk-result-foot">
        <p class="kk-result-meta mb-0">
            @if ($logs->total() > 0)
                Menampilkan <strong>{{ $logs->firstItem() }}</strong> sampai <strong>{{ $logs->lastItem() }}</strong> dari <strong>{{ $logs->total() }}</strong> log
            @else
                0 log ditemukan
            @endif
        </p>
        {{ $logs->links() }}
    </div>
</div>
@endsection
