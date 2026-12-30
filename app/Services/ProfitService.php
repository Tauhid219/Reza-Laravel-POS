<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Order;
use App\Models\SaleReturn;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Profit figures. VAT is collected for the government, so it is never revenue.
 * Returns count in the period they happen in, not the period of the sale.
 */
class ProfitService
{
    /** @return array<string, float|int> */
    public function summary(CarbonInterface $start, CarbonInterface $end): array
    {
        $orders = Order::completed()->whereBetween('order_date', [$start, $end])
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(tax_amount),0) as tax, COALESCE(SUM(total_cost),0) as cost, COALESCE(SUM(discount_amount),0) as discount')
            ->first();
        $returns = SaleReturn::whereBetween('returned_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(total_amount),0) as total, COALESCE(SUM(tax_amount),0) as tax, COALESCE(SUM(restocked_cost),0) as cost')
            ->first();

        $sales = $orders->total - $orders->tax;
        $returned = $returns->total - $returns->tax;
        $cogs = $orders->cost - $returns->cost;
        $gross = $sales - $returned - $cogs;
        $expenses = (float) Expense::datedBetween($start, $end)->sum('amount');
        $adjustment = (float) StockMovement::whereBetween('created_at', [$start, $end])
            ->whereIn('type', ['audit', 'adjustment'])->sum(DB::raw('quantity * unit_cost'));

        return array_map(fn ($v) => is_int($v) ? $v : round((float) $v, 2), [
            'orders_count' => (int) $orders->n,
            'sales' => $sales,
            'returns' => $returned,
            'net_sales' => $sales - $returned,
            'cogs' => $cogs,
            'gross_profit' => $gross,
            'expenses' => $expenses,
            'stock_adjustment' => $adjustment,
            'net_profit' => $gross - $expenses + $adjustment,
            'discounts' => $orders->discount,
            'vat_collected' => $orders->tax - $returns->tax,
        ]);
    }
}
