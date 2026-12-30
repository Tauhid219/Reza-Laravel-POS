<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\CashRegister;
use App\Models\PeriodClosing;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Month-end book closing: nothing dated on or before the lock date may change. */
class PeriodService
{
    public function __construct(private ProfitService $profit) {}

    public function lockedThrough(): ?Carbon
    {
        $end = PeriodClosing::max('period_end');

        return $end ? Carbon::parse($end)->endOfDay() : null;
    }

    public function isLocked(CarbonInterface|string $date): bool
    {
        $lock = $this->lockedThrough();

        return $lock !== null && Carbon::parse($date)->lessThanOrEqualTo($lock);
    }

    public function assertOpen(CarbonInterface|string $date, string $field = 'date'): void
    {
        if ($this->isLocked($date)) {
            throw ValidationException::withMessages([
                $field => ['The books are closed up to '.$this->lockedThrough()->format('d M Y').'. Transactions on or before that date cannot be added, changed or removed.'],
            ]);
        }
    }

    public function close(string $month): PeriodClosing
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        return DB::transaction(function () use ($start, $end) {
            if ($end->isFuture()) {
                $this->fail('A month can only be closed after it has ended.');
            }
            if ($this->isLocked($start)) {
                $this->fail($start->format('F Y').' is already closed.');
            }
            if (CashRegister::open()->where('opened_at', '<=', $end)->exists()) {
                $this->fail('A cash register opened in this period is still open. Close every shift first.');
            }

            $closing = PeriodClosing::create([
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'summary' => $this->profit->summary($start, $end),
                'closed_by' => auth()->id(),
                'closed_at' => now(),
            ]);
            ActivityLog::record('period_closed', $closing, label: $start->format('F Y'));

            return $closing;
        });
    }

    public function reopen(PeriodClosing $closing, string $reason): void
    {
        if (! $closing->period_end->isSameDay($this->lockedThrough())) {
            $this->fail('Only the most recently closed month can be reopened.');
        }

        DB::transaction(function () use ($closing, $reason) {
            ActivityLog::record('period_reopened', $closing, ['reason' => $reason, 'summary' => $closing->summary], $closing->period_start->format('F Y'));
            $closing->delete();
        });
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['month' => [$message]]);
    }
}
