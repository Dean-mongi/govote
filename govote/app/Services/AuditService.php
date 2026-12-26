<?php
namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    public static function log(string $action, ?string $detail = null, ?int $schoolId = null, ?int $electionId = null): void
    {
        AuditLog::create([
            'school_id' => $schoolId,
            'election_id' => $electionId,
            'user_id' => Auth::id(),
            'action' => $action,
            'detail' => $detail ? mb_substr($detail, 0, 500) : null,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }
}
