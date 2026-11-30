<?php

namespace App\Http\Controllers;

use App\Reports\CollectionsReport;
use App\Reports\OccupancyReport;
use App\Reports\ReportGeneratorInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /** @return array<string, ReportGeneratorInterface> */
    private function generators(): array
    {
        $map = [];
        foreach ([new OccupancyReport(), new CollectionsReport()] as $generator) {
            $map[$generator->key()] = $generator;
        }

        return $map;
    }

    public function index()
    {
        return view('reports.index', ['reports' => $this->generators()]);
    }

    public function show(Request $request, string $key)
    {
        $report = $this->generators()[$key] ?? abort(404);

        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($request->input('from', now()->startOfMonth()->toDateString()))->startOfDay();
        $to = Carbon::parse($request->input('to', now()->endOfMonth()->toDateString()))->endOfDay();

        return view('reports.show', [
            'report' => $report,
            'from' => $from,
            'to' => $to,
            'columns' => $report->columns(),
            'rows' => $report->rows($from, $to),
            'summary' => $report->summary($from, $to),
            'print' => $request->boolean('print'),
        ]);
    }
}
