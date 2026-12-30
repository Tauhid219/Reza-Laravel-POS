<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\Order;
use App\Models\User;
use App\Services\CashLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashRegisterController extends Controller
{
    /**
     * Display current shift / drawer status or open register form.
     */
    public function index(CashLedger $ledger): View
    {
        $activeRegister = CashRegister::where('user_id', auth()->id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        $shiftOrders = collect();
        $expectedCash = 0;
        $drawer = null;
        $transactions = collect();

        if ($activeRegister) {
            $drawer = $ledger->drawerSummary($activeRegister);
            $transactions = $activeRegister->transactions()->with('user')->latest('id')->get();

            $shiftOrders = Order::completed()->with(['customer', 'payments'])
                ->where('cash_register_id', $activeRegister->id)
                ->latest()
                ->get();

            $expectedCash = $drawer['expected'];
        }

        return view('cash_register.index', compact('activeRegister', 'shiftOrders', 'expectedCash', 'drawer', 'transactions'));
    }

    /**
     * Open a new shift register drawer.
     */
    public function open(Request $request): RedirectResponse
    {
        // Check if current user already has an open register
        $existing = CashRegister::where('user_id', auth()->id())
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return redirect()->route('cash_register.index')
                ->with('error', 'You already have an open register! Please close your current shift first.');
        }

        $validated = $request->validate([
            'cash_in_hand' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:500',
        ]);

        CashRegister::create([
            'user_id' => auth()->id(),
            'cash_in_hand' => $validated['cash_in_hand'],
            'cash_sales' => 0.00,
            'status' => 'open',
            'opened_at' => now(),
            'note' => $validated['note'] ?? null,
        ]);

        return redirect()->route('cash_register.index')
            ->with('success', 'Shift register opened successfully with opening float of ৳' . number_format($validated['cash_in_hand'], 2));
    }

    /**
     * Close an active shift register drawer.
     */
    public function close(Request $request, CashRegister $cashRegister, CashLedger $ledger): RedirectResponse
    {
        // Managers may close a shift somebody forgot; cashiers only their own
        abort_unless($cashRegister->user_id === $request->user()->id || $request->user()->can('cash_register.view_history'), 403);

        if ($cashRegister->status !== 'open') {
            return redirect()->route('cash_register.index')
                ->with('error', 'This register is already closed.');
        }

        $validated = $request->validate([
            'total_cash_submitted' => 'required|numeric|min:0',
            'note' => 'nullable|string|max:500',
        ]);

        $drawer = $ledger->drawerSummary($cashRegister);
        $expectedTotal = $drawer['expected'];
        $submitted = (float) $validated['total_cash_submitted'];
        $difference = round($submitted - $expectedTotal, 2);

        $cashRegister->update([
            'cash_sales' => $drawer['cash_sales'],
            'expected_cash' => $expectedTotal,
            'total_cash_submitted' => $submitted,
            'difference' => $difference,
            'status' => 'closed',
            'closed_at' => now(),
            'note' => $validated['note'] ?? $cashRegister->note,
        ]);

        $diffMessage = $difference == 0
            ? 'Cash balanced perfectly.'
            : ($difference > 0
                ? 'Surplus of +৳' . number_format($difference, 2)
                : 'Shortage of -৳' . number_format(abs($difference), 2));

        return redirect()->route($request->user()->can('cash_register.view_history') ? 'cash_register.history' : 'cash_register.index')
            ->with('success', "Shift register closed successfully! ({$diffMessage})");
    }

    /**
     * Put cash into the drawer or take it out (bank deposit, extra change, owner's withdrawal).
     */
    public function movement(Request $request, CashLedger $ledger): RedirectResponse
    {
        $data = $request->validate([
            'direction' => 'required|in:in,out',
            'amount' => 'required|numeric|min:0.01',
            'note' => 'required|string|max:255',
        ]);
        $register = $ledger->requireRegister();

        if ($data['direction'] === 'out' && $data['amount'] > $ledger->drawerSummary($register)['expected']) {
            return back()->with('error', 'There is not that much cash in the drawer.');
        }

        $ledger->record('cash_'.$data['direction'], $data['direction'] === 'in' ? $data['amount'] : -$data['amount'], 'cash', $register, $register, ['note' => $data['note']]);

        return redirect()->route('cash_register.index')->with('success', 'Cash '.$data['direction'].' of ৳'.number_format($data['amount'], 2).' recorded.');
    }

    /**
     * View history of closed registers / shifts.
     */
    public function history(Request $request): View
    {
        $query = CashRegister::with('user')->where('status', 'closed');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('opened_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('opened_at', '<=', $request->end_date);
        }

        $registers = $query->latest('closed_at')->paginate(15)->withQueryString();
        $staffUsers = User::orderBy('name')->get();

        return view('cash_register.history', compact('registers', 'staffUsers'));
    }
}
