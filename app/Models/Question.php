<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Models\Tag;
use App\Models\User;
use App\Models\Answer;
use App\Models\Concerns\HasVotes;
use App\Models\Concerns\HasComments;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Concerns\HasReports;
use App\Models\Concerns\Hideable;



class Question extends Model
{
    use HasFactory, HasVotes, HasComments, HasReports, Hideable;

    protected $fillable = ['title', 'body'];

    protected static function booted(): void
    {
        static::saving(function (Question $question) {
            if ($question->isDirty('title') || ! $question->slug) {
                $question->slug = Str::slug($question->title);
            }
        });

        static::deleting(function (Question $question) {
            // the database cascade removes the answers without firing events,
            // so their votes and comments have to go first
            Vote::where('votable_type', (new Answer)->getMorphClass())
                ->whereIn('votable_id', $question->answers()->select('id'))
                ->delete();

            Comment::where('commentable_type', (new Answer)->getMorphClass())
                ->whereIn('commentable_id', $question->answers()->select('id'))
                ->delete();

            $question->votes()->delete();
            $question->comments()->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function acceptedAnswer(): BelongsTo
    {
        return $this->belongsTo(Answer::class, 'accepted_answer_id');
    }

  public function scopeMatching(Builder $query, string $term): Builder
{
    if ($query->getConnection()->getDriverName() === 'mysql') {
        return $query->whereRaw(
            'MATCH (questions.title, questions.body) AGAINST (? IN NATURAL LANGUAGE MODE)',
            [$term]
        );
    }

    // '!' is the escape character, so a user's %, _ and ! are matched literally.
    $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

    return $query->where(fn (Builder $q) => $q
        ->whereRaw("questions.title LIKE ? ESCAPE '!'", [$like])
        ->orWhereRaw("questions.body LIKE ? ESCAPE '!'", [$like]));
}

  public function scopeSearch(Builder $query, string $term): Builder
    {
        $query->matching($term);

        if ($query->getConnection()->getDriverName() === 'mysql') {
            $query->orderByRaw(
                'MATCH (questions.title, questions.body) AGAINST (? IN NATURAL LANGUAGE MODE) DESC',
                [$term]
            );
        }

        return $query->latest('questions.id');
    }
}