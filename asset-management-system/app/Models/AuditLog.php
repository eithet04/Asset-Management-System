<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'actor_user_id', 'actor_name', 'actor_email', 'actor_role', 'module', 'action', 'result', 'subject_type', 'subject_id',
    'subject_label', 'department_id', 'description', 'changes', 'details', 'ip_address', 'user_agent', 'route_name', 'created_at',
])]
class AuditLog extends Model
{
    // This ledger records record-level CRUD, access, and significant data changes. It may coexist with asset activities.
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** @return array<string, string> */
    public function readableDetails(): array
    {
        $readable = [];
        foreach ($this->details ?? [] as $key => $value) {
            if ($key === 'http_method') {
                $method = strtoupper((string) $value);
                $readable['Activity'] = match ($method) {
                    'GET' => 'Viewed a page',
                    'HEAD' => 'Checked a page',
                    'POST' => 'Submitted an action',
                    'PUT', 'PATCH' => 'Updated a record',
                    'DELETE' => 'Removed a record',
                    default => 'Performed an action',
                };

                continue;
            }

            if ($key === 'http_status') {
                $readable['Outcome'] = (int) $value < 400 ? 'Completed successfully' : 'Needs attention';

                continue;
            }

            $label = (string) str($key)->replace('_', ' ')->headline();
            $readable[$label] = is_scalar($value)
                ? (string) $value
                : (json_encode($value, JSON_UNESCAPED_UNICODE) ?: 'Details recorded');
        }

        return $readable;
    }

    public function deviceDescription(): ?string
    {
        if (blank($this->user_agent)) {
            return null;
        }

        $userAgent = $this->user_agent;
        $browser = str_contains($userAgent, 'Edg/') ? 'Microsoft Edge'
            : (str_contains($userAgent, 'Chrome/') ? 'Google Chrome'
                : (str_contains($userAgent, 'Firefox/') ? 'Mozilla Firefox'
                    : (str_contains($userAgent, 'Safari/') ? 'Safari' : 'Web browser')));
        $platform = str_contains($userAgent, 'Windows') ? 'Windows'
            : (str_contains($userAgent, 'Android') ? 'Android'
                : (str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') ? 'Apple device'
                    : (str_contains($userAgent, 'Mac OS') ? 'macOS'
                        : (str_contains($userAgent, 'Linux') ? 'Linux' : null))));

        return $platform ? "{$browser} on {$platform}" : $browser;
    }
}
