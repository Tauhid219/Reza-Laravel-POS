<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\DuePaymentService;
use App\Services\StatementService;
use App\Support\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * Display a listing of suppliers.
     */
    public function index(): View
    {
        $suppliers = Supplier::withCount('purchases')->withSum('purchases', 'due_amount')
            ->latest()
            ->paginate(15);

        return view('suppliers.index', compact('suppliers'));
    }

    /**
     * Store a newly created supplier.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:suppliers,phone',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string|max:500',
            'status' => 'nullable|boolean',
        ]);

        $validated['status'] = $request->has('status') ? (bool) $request->status : true;

        Supplier::create($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier created successfully!');
    }

    /**
     * Update the specified supplier.
     */
    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:suppliers,phone,' . $supplier->id,
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string|max:500',
            'status' => 'required|boolean',
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier updated successfully!');
    }

    /**
     * Remove the specified supplier.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->count() > 0) {
            return redirect()->route('suppliers.index')
                ->with('error', 'Cannot delete this supplier because there are purchase records linked to it!');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier deleted successfully!');
    }

    /**
     * Every purchase, payment and return of one supplier with a running balance.
     */
    public function statement(Supplier $supplier, StatementService $statements): View
    {
        return view('partials.statement', ['party' => $supplier, 'title' => 'Supplier Statement', 'back' => route('suppliers.index'), 'rows' => $statements->forSupplier($supplier)]);
    }

    public function pay(Request $request, Supplier $supplier, DuePaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => ['required', Rule::in(PaymentMethod::keys())],
            'from_drawer' => 'nullable|boolean',
            'note' => 'nullable|string|max:255',
        ]);
        $payment = $payments->paySupplier($supplier, (float) $data['amount'], $data['payment_method'], $request->boolean('from_drawer'), $data['note'] ?? null);

        return back()->with('success', "Payment {$payment->payment_no} of ৳".number_format($payment->amount, 2)." to {$supplier->name} recorded.");
    }
}
