<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

trait Hideable
{
    protected function initializeHideable(): void
    {
        $this->mergeCasts(['hidden_at' => 'datetime']);
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('hidden_at'));
    }

    /** The author and moderators still see hidden content. */
    public function canBeSeenBy(?User $viewer): bool
    {
        if (! $this->isHidden()) {
            return true;
        }

        return $viewer !== null
            && ($viewer->id === $this->user_id || Gate::forUser($viewer)->allows('moderate'));
    }
}