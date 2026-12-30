<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\PeriodClosing;
use App\Services\PeriodService;
use App\Services\ProfitService;
use App\Services\TallyExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Month-end closing and the export for the accountant. */
class AccountingController extends Controller
{
    public function index(PeriodService $periods, ProfitService $profit): View
    {
        $lock = $periods->lockedThrough();
        $first = Order::min('order_date');
        // The next month to close: right after the lock, or the first month with sales
        $next = $lock ? $lock->copy()->addDay()->startOfMonth() : Carbon::parse($first ?? now())->startOfMonth();
        $canClose = $next->copy()->endOfMonth()->isPast();

        return view('accounting.index', [
            'closings' => PeriodClosing::with('closer')->latest('period_end')->paginate(12),
            'lock' => $lock,
            'next' => $next,
            'canClose' => $canClose,
            'preview' => $profit->summary($next, $next->copy()->endOfMonth()),
        ]);
    }

    public function close(Request $request, PeriodService $periods): RedirectResponse
    {
        $data = $request->validate(['month' => 'required|date_format:Y-m']);
        $closing = $periods->close($data['month']);

        return redirect()->route('accounting.index')->with('success', $closing->period_start->format('F Y').' is closed. Nothing dated in or before that month can be changed now.');
    }

    public function reopen(Request $request, PeriodClosing $closing, PeriodService $periods): RedirectResponse
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $periods->reopen($closing, $data['reason']);

        return redirect()->route('accounting.index')->with('success', $closing->period_start->format('F Y').' has been reopened.');
    }

    public function tally(Request $request, TallyExportService $tally): Response|RedirectResponse
    {
        $data = $request->validate(['start_date' => 'required|date', 'end_date' => 'required|date|after_or_equal:start_date']);
        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = Carbon::parse($data['end_date'])->endOfDay();
        $xml = $tally->export($start, $end);

        if ($tally->voucherCount() === 0) {
            return back()->with('error', 'There are no transactions in this date range.');
        }
        ActivityLog::record('tally_exported', label: $start->format('d M Y').' - '.$end->format('d M Y'));

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tally-'.$start->format('Ymd').'-'.$end->format('Ymd').'.xml"',
        ]);
    }
}
