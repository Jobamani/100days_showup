<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use App\Support\ModerationVisibility;

class AdminReportActionController extends Controller
{
    public function dismiss(Request $request, Report $report): RedirectResponse
    {
        $closed = DB::transaction(function () use ($request, $report) {
            $closed = $report->resolve(ReportStatus::Dismissed, $request->user());

            if ($closed && $report->reportable) {
                ModerationVisibility::refresh($report->reportable);
            }

            if ($closed) {   // a double click resolves nothing, so it logs nothing
                AuditLog::record($request->user(), AuditAction::ReportDismissed, ['report_id' => $report->id]);
            }

            return $closed;
        });

        return back()->with('status', $closed ? 'Report dismissed.' : 'This report was already resolved.');
    }

   public function remove(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('resolve', $report);

        DB::transaction(function () use ($request, $report) {
            $target = $report->reportable;

            // logged first, while the content still exists to be snapshotted
            AuditLog::record($request->user(), AuditAction::ContentRemoved, [
                'report_id' => $report->id,
                'subject_type' => $report->reportable_type,
                'subject_id' => $report->reportable_id,
                'target_user_id' => $target?->user_id,
                'meta' => $target === null
                    ? ['reason' => $report->reason->value, 'already_gone' => true]
                    : ['reason' => $report->reason->value, 'excerpt' => $this->excerpt($target)],
            ]);

            $target?->delete();

            Report::query()
                ->where('reportable_type', $report->reportable_type)
                ->where('reportable_id', $report->reportable_id)
                ->where('status', ReportStatus::Open->value)
                ->update([
                    'status' => ReportStatus::Actioned->value,
                    'resolved_by' => $request->user()->id,
                    'resolved_at' => now(),
                ]);
        });

        return back()->with('status', 'Content removed.');
    }

    public function ban(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('resolve', $report);

        $author = $report->reportable?->user;

        if ($author === null) {
            return back()->with('status', 'The content is gone, so its author is unknown.');
        }

        Gate::authorize('ban', $author);

        DB::transaction(function () use ($request, $report, $author) {
            $author->forceFill(['banned_at' => now()])->save();
            $author->tokens()->delete();
            $report->resolve(ReportStatus::Actioned, $request->user());
            ModerationVisibility::refresh($report->reportable);
            AuditLog::record($request->user(), AuditAction::UserBanned, [
                'report_id' => $report->id,
                'target_user_id' => $author->id,
                'meta' => ['reason' => $report->reason->value],
            ]);
        });

        return back()->with('status', "{$author->name} was banned.");
    }

    private function excerpt(Model $target): string
{
    $text = $target instanceof \App\Models\Question ? $target->title : $target->body;

    return Str::limit($text, 197);   // 197 + "..." = 200 at most
}
}