<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Order;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Support\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;
use XMLWriter;

/**
 * Day book as Tally "Import Data" XML: ledger masters first, then vouchers.
 *
 * Tally's sign rule: a debit line has ISDEEMEDPOSITIVE=Yes and a negative
 * AMOUNT, a credit line has No and a positive one. Every voucher sums to zero.
 * REMOTEID stays the same between exports so Tally can recognise a voucher.
 */
class TallyExportService
{
    /** @var array<string, string> ledger name => Tally group */
    private array $ledgers = [];

    /** @var list<array<string, mixed>> */
    private array $vouchers = [];

    public function export(CarbonInterface $start, CarbonInterface $end): string
    {
        $this->ledgers = $this->vouchers = [];
        $range = [$start, $end];

        foreach (Order::completed()->with(['customer', 'tradeIn'])->whereBetween('order_date', $range)->orderBy('id')->get() as $o) {
            $party = $this->customer($o->customer);
            $this->voucher('Sales', "sale-{$o->id}", $o->order_date, $o->invoice_no, 'POS sale', [
                [$party, $o->total_amount],
                [$this->ledger('Sales', 'Sales Accounts'), -($o->total_amount - $o->tax_amount)],
                [$this->ledger('VAT Payable', 'Duties & Taxes'), -$o->tax_amount],
            ]);
            $this->voucher('Journal', "tradein-{$o->id}", $o->order_date, $o->invoice_no, 'Used item taken in exchange: '.$o->tradeIn?->item_name, [
                [$this->ledger('Trade-in Purchases', 'Purchase Accounts'), $o->trade_in_amount],
                [$party, -$o->trade_in_amount],
            ]);
        }

        foreach (SaleReturn::with(['customer', 'order'])->whereBetween('returned_at', $range)->orderBy('id')->get() as $r) {
            $this->voucher('Credit Note', "salereturn-{$r->id}", $r->returned_at, $r->return_no, "Return against {$r->order->invoice_no}", [
                [$this->ledger('Sales Returns', 'Sales Accounts'), $r->total_amount - $r->tax_amount],
                [$this->ledger('VAT Payable', 'Duties & Taxes'), $r->tax_amount],
                [$this->customer($r->customer), -$r->total_amount],
            ]);
        }

        foreach (Purchase::with('supplier')->whereDate('purchase_date', '>=', $start)->whereDate('purchase_date', '<=', $end)->orderBy('id')->get() as $p) {
            $this->voucher('Purchase', "purchase-{$p->id}", $p->purchase_date, $p->purchase_no, 'Goods received', [
                [$this->ledger('Purchases', 'Purchase Accounts'), $p->total_amount],
                [$this->supplier($p->supplier), -$p->total_amount],
            ]);
        }

        foreach (PurchaseReturn::with('supplier')->whereBetween('returned_at', $range)->orderBy('id')->get() as $r) {
            $this->voucher('Debit Note', "purchasereturn-{$r->id}", $r->returned_at, $r->return_no, 'Goods returned to supplier', [
                [$this->supplier($r->supplier), $r->total_amount],
                [$this->ledger('Purchase Returns', 'Purchase Accounts'), -$r->total_amount],
            ]);
        }

        foreach (CashTransaction::with(['customer', 'supplier', 'reference'])->whereBetween('occurred_at', $range)->orderBy('id')->get() as $tx) {
            $other = match (true) {
                $tx->customer !== null => $this->customer($tx->customer),
                $tx->supplier !== null => $this->supplier($tx->supplier),
                in_array($tx->type, ['expense', 'expense_void'], true) => $this->ledger($this->expenseName($tx), 'Indirect Expenses'),
                default => $this->ledger('Cash Drawer Transfers', 'Suspense A/c'),
            };
            $this->voucher($tx->amount > 0 ? 'Receipt' : 'Payment', "money-{$tx->id}", $tx->occurred_at, "TX-{$tx->id}", $tx->note ?: str_replace('_', ' ', $tx->type), [
                [$this->moneyLedger($tx->payment_method), $tx->amount],
                [$other, -$tx->amount],
            ]);
        }

        return $this->xml();
    }

    public function voucherCount(): int
    {
        return count($this->vouchers);
    }

    private function expenseName(CashTransaction $tx): string
    {
        return $tx->reference?->category?->name ?? 'Other Expenses';
    }

    private function customer($customer): string
    {
        return $this->ledger($customer->is_walk_in ? 'Walk-in Customer' : "{$customer->name} (C-{$customer->id})", 'Sundry Debtors');
    }

    private function supplier($supplier): string
    {
        return $this->ledger("{$supplier->name} (S-{$supplier->id})", 'Sundry Creditors');
    }

    private function moneyLedger(string $method): string
    {
        return $method === 'cash' ? $this->ledger('Cash', 'Cash-in-Hand') : $this->ledger(PaymentMethod::label($method).' Account', 'Bank Accounts');
    }

    private function ledger(string $name, string $group): string
    {
        $this->ledgers[$name] = $group;

        return $name;
    }

    /** @param list<array{0: string, 1: float|string}> $lines positive = debit, negative = credit */
    private function voucher(string $type, string $id, CarbonInterface $date, string $number, string $narration, array $lines): void
    {
        $lines = array_values(array_filter(array_map(fn ($l) => [$l[0], round((float) $l[1], 2)], $lines), fn ($l) => $l[1] != 0));
        if ($lines === []) {
            return;
        }
        if (round(array_sum(array_column($lines, 1)), 2) != 0) {
            throw ValidationException::withMessages(['month' => ["{$type} {$number} does not balance, so the export was stopped."]]);
        }
        $this->vouchers[] = compact('type', 'id', 'date', 'number', 'narration', 'lines');
    }

    private function xml(): string
    {
        $x = new XMLWriter;
        $x->openMemory();
        $x->setIndent(true);
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('ENVELOPE');
        $x->startElement('HEADER');
        $this->text($x, 'TALLYREQUEST', 'Import Data');
        $x->endElement();
        $x->startElement('BODY');
        $x->startElement('IMPORTDATA');
        $x->startElement('REQUESTDESC');
        $this->text($x, 'REPORTNAME', 'All Masters');
        $x->startElement('STATICVARIABLES');
        $this->text($x, 'SVCURRENTCOMPANY', Setting::get('tally_company') ?: Setting::get('company_name', 'Reza POS'));
        $x->endElement();
        $x->endElement();
        $x->startElement('REQUESTDATA');

        foreach ($this->ledgers as $name => $group) {
            $x->startElement('TALLYMESSAGE');
            $x->writeAttribute('xmlns:UDF', 'TallyUDF');
            $x->startElement('LEDGER');
            $x->writeAttribute('NAME', $this->clean($name));
            $x->writeAttribute('ACTION', 'Create');
            $this->text($x, 'NAME', $name);
            $this->text($x, 'PARENT', $group);
            $x->endElement();
            $x->endElement();
        }

        foreach ($this->vouchers as $v) {
            $x->startElement('TALLYMESSAGE');
            $x->writeAttribute('xmlns:UDF', 'TallyUDF');
            $x->startElement('VOUCHER');
            $x->writeAttribute('REMOTEID', 'rezapos-'.$v['id']);
            $x->writeAttribute('VCHTYPE', $v['type']);
            $x->writeAttribute('ACTION', 'Create');
            $this->text($x, 'DATE', $v['date']->format('Ymd'));
            $this->text($x, 'NARRATION', $v['narration']);
            $this->text($x, 'VOUCHERTYPENAME', $v['type']);
            $this->text($x, 'VOUCHERNUMBER', $v['number']);
            foreach ($v['lines'] as [$ledger, $amount]) {
                $x->startElement('ALLLEDGERENTRIES.LIST');
                $this->text($x, 'LEDGERNAME', $ledger);
                $this->text($x, 'ISDEEMEDPOSITIVE', $amount > 0 ? 'Yes' : 'No');
                $this->text($x, 'AMOUNT', number_format(-$amount, 2, '.', ''));
                $x->endElement();
            }
            $x->endElement();
            $x->endElement();
        }

        $x->endDocument(); // closes every open element

        return $x->outputMemory();
    }

    private function text(XMLWriter $x, string $tag, string $value): void
    {
        $x->writeElement($tag, $this->clean($value));
    }

    /** Control characters are not allowed in XML even when escaped. */
    private function clean(string $value): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
    }
}
