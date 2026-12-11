<?php

namespace App\Models;

use App\Enums\AuditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    // no $fillable on purpose: rows are only ever created through record()

    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Audit log entries are append-only.'));
    }

    public static function record(User $actor, AuditAction $action, array $attrs = []): self
    {
        return static::write($actor->id, $actor->name, $action, $attrs);
    }

    public static function recordSystem(AuditAction $action, array $attrs = []): self
    {
        return static::write(null, 'system', $action, $attrs);
    }

    private static function write(?int $actorId, string $actorName, AuditAction $action, array $attrs): self
    {
        $log = new static;
        $log->forceFill([
            'actor_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            ...Arr::only($attrs, ['report_id', 'subject_type', 'subject_id', 'target_user_id', 'meta']),
        ])->save();

        return $log;
}
}