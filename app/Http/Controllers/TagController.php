<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use App\Support\Reputation;

class TagController extends Controller
{
    private const SORTS = ['newest', 'votes'];

    public function __invoke(Request $request, Tag $tag): View
    {
        $sort = in_array($request->query('sort'), self::SORTS, true)
            ? $request->query('sort')
            : 'newest';

        $raw = $request->query('q');
        $validator = Validator::make(
            ['q' => $raw],
            ['q' => ['nullable', 'string', 'min:3', 'max:100']],
            [],
            ['q' => 'search term'],
        );

        $term = (! $validator->fails() && is_string($raw)) ? trim($raw) : '';

        $questions = $tag->questions()->visible()
            ->when($term !== '', fn ($query) => $query->matching($term))
            //->with(['user', 'tags'])
            ->with(['user' => fn ($q) => $q->withReputation(), 'tags'])
            ->withCount('answers')
            ->withSum('votes as score', 'value')
            ->when($sort === 'votes', fn ($query) => $query->orderByRaw('COALESCE(score, 0) DESC'))
            ->latest('questions.id')
            ->paginate(10)
            ->withQueryString();

        $view = view('tags.show', compact('tag', 'questions', 'term', 'sort'));

        return $validator->fails() ? $view->withErrors($validator) : $view;
    }
}