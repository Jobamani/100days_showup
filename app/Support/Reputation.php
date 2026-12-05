<?php

namespace App\Support;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Reputation
{
    /** Displayed reputation of one user (floored at 0), computed from the live data. */
    public static function for(User $user): int
    {
        return (int) User::query()->withReputation()->whereKey($user->getKey())->value('reputation');
    }

    /**
     * Correlated subquery returning the raw (unfloored) reputation of the user whose id is $userId.
     * Every interpolated value is an int cast from config or a column name chosen by our own code.
     */
    public static function sql(string $userId = 'users.id'): string
    {
        $questionUp = (int) config('reputation.question_upvote');
        $answerUp = (int) config('reputation.answer_upvote');
        $down = (int) config('reputation.downvote');
        $accepted = (int) config('reputation.accepted_answer');

        $pdo = DB::connection()->getPdo();
        $question = $pdo->quote((new Question)->getMorphClass());
        $answer = $pdo->quote((new Answer)->getMorphClass());

        $questionVotes = "SELECT COALESCE(SUM(CASE WHEN v.value > 0 THEN {$questionUp} ELSE {$down} END), 0)
            FROM votes v JOIN questions q ON q.id = v.votable_id
            WHERE v.votable_type = {$question} AND q.user_id = {$userId} AND v.user_id <> {$userId}";

        $answerVotes = "SELECT COALESCE(SUM(CASE WHEN v.value > 0 THEN {$answerUp} ELSE {$down} END), 0)
            FROM votes v JOIN answers a ON a.id = v.votable_id
            WHERE v.votable_type = {$answer} AND a.user_id = {$userId} AND v.user_id <> {$userId}";

        $acceptedAnswers = "SELECT COUNT(*) * {$accepted}
            FROM answers a JOIN questions q ON q.accepted_answer_id = a.id
            WHERE a.user_id = {$userId} AND q.user_id <> {$userId}";

        return "({$questionVotes}) + ({$answerVotes}) + ({$acceptedAnswers})";
    }
}