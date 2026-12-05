<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * Mencatat aktivitas pengguna.
     */
    public function log(
        string $action,
        string $module,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Mencatat aktivitas penambahan data.
     */
    public function created(
        string $module,
        string $description,
        array $newValues = []
    ): AuditLog {
        return $this->log(
            'create',
            $module,
            $description,
            null,
            $newValues
        );
    }

    /**
     * Mencatat aktivitas perubahan data.
     */
    public function updated(
        string $module,
        string $description,
        array $oldValues = [],
        array $newValues = []
    ): AuditLog {
        return $this->log(
            'update',
            $module,
            $description,
            $oldValues,
            $newValues
        );
    }

    /**
     * Mencatat aktivitas penghapusan data.
     */
    public function deleted(
        string $module,
        string $description,
        array $oldValues = []
    ): AuditLog {
        return $this->log(
            'delete',
            $module,
            $description,
            $oldValues,
            null
        );
    }

    /**
     * Mencatat aktivitas umum seperti login dan logout.
     */
    public function activity(
        string $module,
        string $description
    ): AuditLog {
        return $this->log(
            'activity',
            $module,
            $description
        );
    }
}
