<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdminReportActionController extends Controller
{
    public function dismiss(Request $request, Report $report): RedirectResponse
    {
        // no policy check on purpose: a double click is the normal case, so say "already resolved"
        $closed = $report->resolve(ReportStatus::Dismissed, $request->user());

        return back()->with('status', $closed ? 'Report dismissed.' : 'This report was already resolved.');
    }

    public function remove(Request $request, Report $report): RedirectResponse
    {
        Gate::authorize('resolve', $report);

        DB::transaction(function () use ($request, $report) {
            // the model's deleting hooks already clean up votes and comments
            $report->reportable?->delete();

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
            $report->resolve(ReportStatus::Actioned, $request->user());
        });

        return back()->with('status', "{$author->name} was banned.");
    }
}