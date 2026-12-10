<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class ActivityLogger
{
    private static ?bool $tableExists = null;

    public static function log(string $event, string $description, ?Model $subject = null, array $properties = [], ?int $userId = null): ?ActivityLog
    {
        try {
            if (self::$tableExists !== true && ! (self::$tableExists = Schema::hasTable('activity_logs'))) {
                return null;
            }

            $request = app()->bound('request') ? request() : null;

            return ActivityLog::query()->create([
                'user_id' => $userId ?? auth()->id(),
                'event' => $event,
                'subject_type' => $subject ? $subject->getMorphClass() : null,
                'subject_id' => $subject?->getKey(),
                'description' => Str::limit($description, 250),
                'properties' => $properties ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            ]);
        } catch (Throwable $exception) {
            // Le journal ne doit jamais bloquer une action de l'admin.
            report($exception);

            return null;
        }
    }
}
