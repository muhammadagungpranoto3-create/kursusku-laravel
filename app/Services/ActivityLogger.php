<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * UAS Project Akhir 16 - pencatat Audit Log.
 *
 * Dipanggil SETELAH proses CREATE/UPDATE/DELETE berhasil, sehingga transaksi yang
 * gagal tidak ikut tercatat. Kegagalan mencatat log tidak boleh membatalkan aksi
 * utama (data sudah tersimpan), jadi error hanya dilaporkan ke log Laravel.
 */
class ActivityLogger
{
    public static function record(string $action, string $module, ?int $recordId, string $description): ?ActivityLog
    {
        try {
            return ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => $action,
                'module' => $module,
                'record_id' => $recordId,
                'description' => mb_substr($description, 0, 255),
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    public static function created(string $module, ?int $recordId, string $description): ?ActivityLog
    {
        return self::record(ActivityLog::ACTION_CREATE, $module, $recordId, $description);
    }

    public static function updated(string $module, ?int $recordId, string $description): ?ActivityLog
    {
        return self::record(ActivityLog::ACTION_UPDATE, $module, $recordId, $description);
    }

    public static function deleted(string $module, ?int $recordId, string $description): ?ActivityLog
    {
        return self::record(ActivityLog::ACTION_DELETE, $module, $recordId, $description);
    }
}
