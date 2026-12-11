<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Answer;
use App\Models\Comment;
use App\Models\Question;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use App\Models\Report;
use App\Support\ModerationVisibility;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function question(StoreReportRequest $request, Question $question): RedirectResponse
    {
        return $this->file($request, $question);
    }

    public function answer(StoreReportRequest $request, Answer $answer): RedirectResponse
    {
        return $this->file($request, $answer);
    }

    public function comment(StoreReportRequest $request, Comment $comment): RedirectResponse
    {
        return $this->file($request, $comment);
    }

    private function file(StoreReportRequest $request, Question|Answer|Comment $reportable): RedirectResponse
    {
        $user = $request->user();

        abort_if($reportable->user_id === $user->id, 403, 'You cannot report your own post.');

        // layer 1: a friendly check; layer 2: the unique index catches a double-click race
        $already = $reportable->reports()->where('user_id', $user->id)->exists();

        if (! $already) {
            abort_if(
                Report::where('user_id', $user->id)->where('created_at', '>=', now()->subDay())->count()
                    >= (int) config('moderation.daily_report_cap'),
                429,
                'You have reached today\'s report limit.',
            );

            try {
                DB::transaction(function () use ($request, $reportable, $user) {
                    $report = $reportable->reports()->make($request->validated());
                    $report->user()->associate($user);
                    $report->save();

                    ModerationVisibility::refresh($reportable);
                });
            } catch (UniqueConstraintViolationException) {
                $already = true;
            }
        }

        return back()->with('status', $already ? 'You already reported this.' : 'Thanks, we will review this.');
    }
}