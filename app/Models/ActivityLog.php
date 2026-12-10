<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * UAS Project Akhir 16 - satu baris riwayat aktivitas staff (Audit Log).
 */
class ActivityLog extends Model
{
    public const ACTION_CREATE = 'CREATE';

    public const ACTION_UPDATE = 'UPDATE';

    public const ACTION_DELETE = 'DELETE';

    public const ACTIONS = [self::ACTION_CREATE, self::ACTION_UPDATE, self::ACTION_DELETE];

    public const MODULES = ['Course', 'Participant', 'Enrollment'];

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'record_id',
        'description',
        'ip_address',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
