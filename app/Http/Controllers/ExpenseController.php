<?php

namespace App\Http\Controllers;

use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\CashLedger;
use App\Services\PeriodService;
use App\Support\Csv;
use App\Support\DocumentNumber;
use App\Support\PaymentMethod;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $request->validate(['start_date' => 'nullable|date', 'end_date' => 'nullable|date', 'category' => 'nullable|integer']);
        $start = $request->date('start_date') ?? now()->startOfMonth();
        $end = $request->date('end_date') ?? now()->endOfMonth();

        $query = Expense::with(['category', 'user'])
            ->datedBetween($start, $end)
            ->when($request->category, fn ($q, $id) => $q->where('expense_category_id', $id));

        if ($request->export === 'csv') {
            return Csv::download('expenses', ['No', 'Date', 'Category', 'Description', 'Method', 'Amount', 'Entered By'],
                $query->orderBy('id')->lazy()->map(fn ($e) => [$e->expense_no, $e->expense_date->toDateString(), $e->category->name, $e->description, PaymentMethod::label($e->payment_method), $e->amount, $e->user->name]));
        }

        return view('expenses.index', [
            'total' => (clone $query)->sum('amount'),
            'expenses' => $query->latest('expense_date')->latest('id')->paginate(20)->withQueryString(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'start' => $start,
            'end' => $end,
        ]);
    }

    public function store(Request $request, CashLedger $cash, PeriodService $periods): RedirectResponse
    {
        $data = $request->validate([
            'expense_category_id' => 'required_without:new_category|nullable|exists:expense_categories,id',
            'new_category' => 'nullable|string|max:100',
            'expense_date' => 'required|date|before_or_equal:today',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => ['required', Rule::in(PaymentMethod::keys())],
            'from_drawer' => 'nullable|boolean',
            'description' => 'nullable|string|max:255',
        ]);
        $periods->assertOpen($data['expense_date'], 'expense_date');

        $expense = DB::transaction(function () use ($data, $request, $cash) {
            $register = $request->boolean('from_drawer') && $data['payment_method'] === 'cash' ? $cash->requireRegister('from_drawer') : null;
            $categoryId = filled($data['new_category'] ?? null)
                ? ExpenseCategory::firstOrCreate(['name' => trim($data['new_category'])])->id
                : $data['expense_category_id'];

            $expense = Expense::create([
                'expense_no' => DocumentNumber::next('EXP'),
                'expense_category_id' => $categoryId,
                'user_id' => $request->user()->id,
                'expense_date' => $data['expense_date'],
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'description' => $data['description'] ?? null,
            ]);
            $cash->record('expense', -$expense->amount, $expense->payment_method, $expense, $register, [
                'note' => $expense->description,
                'occurred_at' => Carbon::parse($data['expense_date'])->setTimeFrom(now()),
            ]);

            return $expense;
        });

        return back()->with('success', "Expense {$expense->expense_no} of ৳".number_format($expense->amount, 2).' saved.');
    }

    public function destroy(Expense $expense, PeriodService $periods): RedirectResponse
    {
        $periods->assertOpen($expense->expense_date, 'expense_date');

        DB::transaction(function () use ($expense) {
            $rows = CashTransaction::whereMorphedTo('reference', $expense)->with('cashRegister')->get();
            // A closed shift has been counted and signed off; its figures must not move
            if ($rows->contains(fn ($tx) => $tx->cashRegister && ! $tx->cashRegister->isOpen())) {
                throw ValidationException::withMessages(['expense' => ['This expense was paid from a drawer whose shift is already closed, so it cannot be deleted.']]);
            }
            $rows->each->delete();
            $expense->delete();
        });

        return back()->with('success', "Expense {$expense->expense_no} deleted.");
    }
}
