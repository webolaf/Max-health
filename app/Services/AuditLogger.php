<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AuditLogger
{
    /** Keys that must never be written to the audit trail. */
    protected const SENSITIVE = [
        'password', 'password_confirmation', 'current_password', 'temporary_password', 'remember_token',
        'two_factor_secret', 'two_factor_code', 'code', '_token', 'token', 'api_key', 'secret',
    ];

    /** $system: an automatic action (scheduler, queue), recorded as "System" whoever is signed in. */
    public function log(string $action, string $module, ?int $recordId = null, ?array $old = null, ?array $new = null, bool $system = false): AuditLog
    {
        $request = request();
        $log = new AuditLog();
        $log->forceFill([
            'user_id' => $system ? null : auth()->id(),
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'old_values' => $old !== null ? $this->clean($old) : null,
            'new_values' => $new !== null ? $this->clean($new) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => Str::limit((string) $request?->userAgent(), 490, ''),
            'created_at' => now(),
        ])->save();

        return $log;
    }

    /** Log only the attributes that actually changed on a model. */
    public function logChanges(string $action, string $module, $model, array $original): ?AuditLog
    {
        $changes = Arr::except($model->getChanges(), ['updated_at']);
        if ($changes === []) {
            return null;
        }

        return $this->log($action, $module, $model->getKey(), Arr::only($original, array_keys($changes)), $changes);
    }

    public function clean(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->clean($value) : $value;
        }

        return $clean;
    }
}
