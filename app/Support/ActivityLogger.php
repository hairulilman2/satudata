<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;

final class ActivityLogger
{
    public static function record(
        User $actor,
        string $activity,
        string $details,
        ?int $organizationId = null,
    ): ActivityLog {
        return ActivityLog::query()->create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
            'organization_id' => $organizationId ?? $actor->organization_id,
            'activity' => $activity,
            'details' => $details,
            'occurred_at' => now(),
        ]);
    }
}
