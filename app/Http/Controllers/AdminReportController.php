<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([...array_column(ReportStatus::cases(), 'value'), 'all'])],
        ]);

        $status = $filters['status'] ?? ReportStatus::Open->value;

        $reports = Report::query()           
            ->with([
                'user:id,name',
                'reportable' => fn ($morph) => $morph->morphWith([
                    \App\Models\Question::class => ['user'],
                    \App\Models\Answer::class => ['user'],
                    \App\Models\Comment::class => ['user'],
                ]),
            ])    
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();        

        return view('admin.reports.index', compact('reports', 'status'));
    }
}