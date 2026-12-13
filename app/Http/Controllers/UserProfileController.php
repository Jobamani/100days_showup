<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Support\Reputation;

class UserProfileController extends Controller
{
    public function __invoke(Request $request, User $user, ?string $slug = null): View|RedirectResponse
    {
        abort_if($user->isBanned(), 404);

        if (($slug ?? '') !== Str::slug($user->name)) {
            $url = $user->profileUrl();

            if ($query = $request->getQueryString()) {
                $url .= '?'.$query;
            }

            return redirect($url, 301);
        }

        $user->loadCount([
            'questions' => fn ($query) => $query->visible(),
            'answers' => fn ($query) => $query->visible()
                ->whereHas('question', fn ($q) => $q->visible()),
        ]);

        $stats = [
            'questions' => $user->questions_count,
            'answers' => $user->answers_count,
            'accepted' => $user->answers()
                        ->join('questions', 'questions.accepted_answer_id', '=', 'answers.id')
                        ->visible()
                        ->whereNull('questions.hidden_at')
                        ->count(),
            'reputation' => Reputation::for($user),            
        ];

        $questions = $user->questions()->visible()
            ->with(['user', 'tags'])
            ->withCount('answers')
            ->withSum('votes as score', 'value')
            ->latest('id')
            ->paginate(10, ['*'], 'questions_page')
            ->withQueryString();

        $answers = $user->answers()->visible()
            ->whereHas('question', fn ($query) => $query->visible())
            ->with('question:id,title,slug,accepted_answer_id')
            ->withSum('votes as score', 'value')
            ->latest('id')
            ->paginate(10, ['*'], 'answers_page')
            ->withQueryString();

        return view('users.show', compact('user', 'stats', 'questions', 'answers'));
    }
}