<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Throwable;

class ActivityLogger
{
    public static function log(string $action, string $module, ?string $description = null, ?Model $subject = null, ?int $userId = null): void
    {
        try {
            ActivityLog::create([
                'user_id' => $userId ?? Auth::id(),
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => Request::ip(),
            ]);
        } catch (Throwable $e) {
            report($e); // pencatatan log tidak boleh menggagalkan proses utama
        }
    }
}
