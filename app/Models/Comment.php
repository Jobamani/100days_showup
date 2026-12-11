<?php

namespace App\Models;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Events\CommentCreated;
use App\Models\Concerns\HasReports;
use App\Models\Concerns\Hideable;


class Comment extends Model
{
    use HasFactory, HasReports, Hideable;

    protected $fillable = ['commentable_id', 'commentable_type', 'user_id', 'body'];

    protected $dispatchesEvents = [
        'created' => CommentCreated::class,
    ];

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function commentable()
    {
        return $this->morphTo();
    }
}

