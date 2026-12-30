<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Read-only histories: what happened to stock, and who changed what. */
class HistoryController extends Controller
{
    public function stock(Request $request): View|StreamedResponse
    {
        $request->validate(['product_id' => 'nullable|integer', 'type' => 'nullable|string|max:30', 'start_date' => 'nullable|date', 'end_date' => 'nullable|date']);

        $query = StockMovement::with(['product', 'user', 'reference'])
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->date('start_date'), fn ($q, $d) => $q->where('created_at', '>=', $d->startOfDay()))
            ->when($request->date('end_date'), fn ($q, $d) => $q->where('created_at', '<=', $d->endOfDay()));

        if ($request->export === 'csv') {
            return Csv::download('stock-movements', ['Date', 'Product', 'Code', 'Type', 'Quantity', 'Balance', 'Unit Cost', 'Reference', 'Note', 'User'],
                $query->orderBy('id')->lazy()->map(fn ($m) => [$m->created_at, $m->product->name, $m->product->code, $m->type, $m->quantity, $m->balance_after, $m->unit_cost, self::referenceNumber($m->reference), $m->note, $m->user?->name]));
        }

        return view('inventory.movements', [
            'movements' => $query->latest('id')->paginate(30)->withQueryString(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'code']),
            'types' => StockMovement::distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function activity(Request $request): View
    {
        $request->validate(['user_id' => 'nullable|integer', 'action' => 'nullable|string|max:40']);

        return view('activity.index', [
            'logs' => ActivityLog::with('user')
                ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
                ->when($request->action, fn ($q, $action) => $q->where('action', $action))
                ->latest('id')->paginate(30)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name']),
            'actions' => ActivityLog::distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    public static function referenceNumber(mixed $reference): ?string
    {
        return $reference?->invoice_no ?? $reference?->purchase_no ?? $reference?->return_no ?? $reference?->audit_no;
    }
}
