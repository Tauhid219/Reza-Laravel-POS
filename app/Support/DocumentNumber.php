<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Gap-free, collision-free daily document numbers (INV-20261230-0001).
 * Must be called inside the transaction that saves the document, so that a
 * rolled back document gives its number back.
 */
class DocumentNumber
{
    public static function next(string $prefix): string
    {
        $prefix = rtrim($prefix, '-');
        $key = $prefix.'-'.now()->format('Ymd');

        DB::table('document_sequences')->insertOrIgnore([
            'sequence_key' => $key, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $next = DB::table('document_sequences')->where('sequence_key', $key)->lockForUpdate()->value('last_number') + 1;
        DB::table('document_sequences')->where('sequence_key', $key)->update(['last_number' => $next, 'updated_at' => now()]);

        return $key.'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
