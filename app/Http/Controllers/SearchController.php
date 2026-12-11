<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use App\Support\Reputation;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $raw = $request->query('q');
        $term = is_string($raw) ? trim($raw) : '';

        $validator = Validator::make(
            ['q' => $raw],
            ['q' => ['nullable', 'string', 'min:3', 'max:100']],
            [],
            ['q' => 'search term'],
        );

        if ($validator->fails()) {
            return view('search.index', ['term' => $term, 'questions' => null])
                ->withErrors($validator);
        }

        $questions = $term === ''
            ? null
            : Question::query()
                ->visible()
                ->search($term)
                //->with(['user', 'tags'])
                ->with(['user' => fn ($q) => $q->withReputation(), 'tags'])
                ->withCount('answers')
                ->withSum('votes as score', 'value')
                ->paginate(10)
                ->withQueryString();

        return view('search.index', ['term' => $term, 'questions' => $questions]);
    }
}