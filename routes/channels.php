
<?php

use App\Models\Post;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/*
|--------------------------------------------------------------------------
| Post Comment Channels
|--------------------------------------------------------------------------
|
| Only authenticated users who can view a post may subscribe to its
| private comment channel.
|
*/

Broadcast::channel('posts.{postId}', function ($user, $postId) {
    $post = Post::find($postId);

    if (!$post) {
        return false;
    }

    return $post->published || (int) $user->id === (int) $post->user_id;
});
