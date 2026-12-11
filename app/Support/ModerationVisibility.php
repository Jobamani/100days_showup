<?php

namespace App\Support;

use App\Enums\AuditAction;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ModerationVisibility
{
    /** Recompute hidden_at for one piece of content. Safe to call after any report change. */
    public static function refresh(Model $target): void
    {
        $eligible = static::eligibleOpenReports($target);
        $shouldHide = $eligible >= config('moderation.auto_hide_threshold')
            && ! $target->user?->hasRole(Role::Admin, Role::Editor);   // staff cannot be silenced by brigading

        if ($shouldHide === ($target->hidden_at !== null)) {
            return;
        }

        DB::transaction(function () use ($target, $shouldHide, $eligible) {
            // conditional update: only the request that really flips the state logs it
            $query = DB::table($target->getTable())->where('id', $target->getKey());
            $changed = $shouldHide
                ? $query->whereNull('hidden_at')->update(['hidden_at' => now()])
                : $query->whereNotNull('hidden_at')->update(['hidden_at' => null]);

            if ($changed === 1) {
                AuditLog::recordSystem(
                    $shouldHide ? AuditAction::ContentAutoHidden : AuditAction::ContentAutoRestored,
                    [
                        'subject_type' => $target->getMorphClass(),
                        'subject_id' => $target->getKey(),
                        'meta' => ['eligible_open_reports' => $eligible],
                    ],
                );
            }
        });

        $target->forceFill(['hidden_at' => $shouldHide ? now() : null])->syncOriginalAttribute('hidden_at');
    }

    private static function eligibleOpenReports(Model $target): int
    {
        return $target->reports()
            ->where('status', ReportStatus::Open->value)
            ->whereHas('user', fn ($q) => $q
                ->where('created_at', '<=', now()->subDays((int) config('moderation.min_reporter_age_days')))
                ->whereNull('banned_at'))
            ->count();
    }
}