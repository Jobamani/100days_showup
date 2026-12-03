<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Events\AnswerAccepted;
use Illuminate\Http\Request;

class AcceptAnswerController extends Controller
{
    public function __invoke(Request $request, Answer $answer)
    {
        $question = $answer->question;

        abort_unless($question->user_id === $request->user()->id, 403);
        
        $accepting = $question->accepted_answer_id !== $answer->id;

        $question->accepted_answer_id = $accepting ? $answer->id : null;
        $question->save();

        if ($accepting) {
            AnswerAccepted::dispatch($answer);
        }

        return back();
    }
}