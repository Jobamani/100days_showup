<?php

namespace App\Events;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Comment $comment)
    {
        //
    }

    /**
     * Broadcast only comments belonging to posts.
     */
    public function broadcastWhen(): bool
    {
        return $this->comment->commentable_type === Post::class;
    }

    /**
     * Broadcast on the individual post's private channel.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(
                'posts.' . $this->comment->commentable_id
            ),
        ];
    }

    /**
     * Custom event name for Laravel Echo.
     */
    public function broadcastAs(): string
    {
        return 'post.comment.created';
    }

    /**
     * Send only the data required by the frontend.
     */
    public function broadcastWith(): array
    {
        $this->comment->loadMissing('user');

        return [
            'id' => $this->comment->id,
            'body' => $this->comment->body,
            'user' => [
                'id' => $this->comment->user->id,
                'name' => $this->comment->user->name,
            ],
            'created_at' => $this->comment->created_at
                ->toISOString(),
        ];
    }
}
