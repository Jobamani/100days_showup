<?php

namespace App\Http\Middleware;

use App\Models\Answer;
use App\Models\Comment;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureContentIsVisible
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        foreach (['question', 'answer', 'comment'] as $parameter) {
            $model = $request->route($parameter);

            // 404, not 403: a refusal must not confirm that the content exists
            abort_if($model instanceof Model && ! $this->visibleTo($model, $user), 404);
        }

        return $next($request);
    }

    private function visibleTo(Model $model, ?User $user): bool
    {
        if (method_exists($model, 'canBeSeenBy') && ! $model->canBeSeenBy($user)) {
            return false;
        }

        // an answer, or a comment on a question or answer, is hidden along with its parent
        $parent = match (true) {
            $model instanceof Answer => $model->question,
            $model instanceof Comment => $model->commentable,
            default => null,
        };

        return ! $parent instanceof Model || $this->visibleTo($parent, $user);
    }
}