<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Enums\Role;
use App\Support\FeedCache;
use App\Models\Answer;
use App\Models\Question;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Support\Reputation;


class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
        'avatar',
        'avatar_disk',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            // 'is_admin' => 'boolean',
            'role' => Role::class,
            'banned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (User $user) {
            if ($user->wasChanged('name')) {
                \App\Support\FeedCache::bump();
            }
        });

        static::deleting(function (User $user) {
            // delete through the models, so the Question/Answer hooks remove their votes
            foreach ($user->questions()->get() as $question) {
                $question->delete();
            }
            foreach ($user->answers()->get() as $answer) {
                $answer->delete();
            }
        });
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function questions(): HasMany { return $this->hasMany(Question::class); }
    public function answers(): HasMany   { return $this->hasMany(Answer::class); }

    public function profileUrl(): string
    {
        $params = ['user' => $this->id];

        if (($slug = Str::slug($this->name)) !== '') {
            $params['slug'] = $slug;
        }

        return route('users.show', $params);
    }

    public static function unreadInboxKey(int $id): string
    {
        return "inbox:unread:{$id}";
    }

    public function unreadInboxCount(): int
    {
        return Cache::remember(
            self::unreadInboxKey($this->id),
            now()->addMinutes(10),
            fn () => $this->unreadNotifications()->count(),
        );
    }

    public function forgetUnreadInboxCount(): void
    {
        Cache::forget(self::unreadInboxKey($this->id));
    }

    public function scopeWithReputation(Builder $query): Builder
    {
        if (is_null($query->getQuery()->columns)) {
            $query->select('users.*');
        }

        return $query->selectRaw('('.Reputation::sql('users.id').') as reputation');
    }

    // null when the scope wasn't used, so a forgotten withReputation() can never lazy-query per row
    protected function reputation(): Attribute
    {
        return Attribute::get(fn ($value) => $value === null ? null : max(0, (int) $value));
    }
}
