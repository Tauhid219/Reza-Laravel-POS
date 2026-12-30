<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Writes who changed what to activity_logs. Running balances are left out:
 * those already have their own ledgers.
 */
trait RecordsActivity
{
    public static function bootRecordsActivity(): void
    {
        static::created(fn ($model) => ActivityLog::record('created', $model));
        static::deleted(fn ($model) => ActivityLog::record('deleted', $model));
        static::updated(function ($model) {
            $ignored = ['password', 'remember_token', 'updated_at', 'stock_quantity', 'total_due'];
            $changes = [];
            foreach (array_diff_key($model->getChanges(), array_flip($ignored)) as $field => $new) {
                $changes[$field] = ['old' => $model->getRawOriginal($field), 'new' => $new];
            }
            if (array_key_exists('password', $model->getChanges())) {
                $changes['password'] = ['old' => '***', 'new' => 'changed'];
            }
            if ($changes) {
                ActivityLog::record('updated', $model, $changes);
            }
        });
    }
}
