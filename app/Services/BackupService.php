<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Backup & restore mandiri per akun pedagang (format JSON).
 * Restore menimpa seluruh data akun yang sedang login; ID dibuat ulang agar tidak bentrok dengan akun lain.
 */
class BackupService
{
    /**
     * Urutan tabel (induk lebih dulu).
     * user  : tabel punya kolom user_id
     * scope : untuk tabel tanpa user_id, [kolom induk, tabel induk]
     * fk    : kolom => tabel induk (untuk pemetaan ID baru)
     */
    private const TABLES = [
        'categories' => ['user' => true, 'fk' => []],
        'expense_categories' => ['user' => true, 'fk' => []],
        'suppliers' => ['user' => true, 'fk' => []],
        'customers' => ['user' => true, 'fk' => []],
        'products' => ['user' => true, 'fk' => ['category_id' => 'categories']],
        'capitals' => ['user' => true, 'fk' => []],
        'drawings' => ['user' => true, 'fk' => []],
        'expenses' => ['user' => true, 'fk' => ['expense_category_id' => 'expense_categories']],
        'purchases' => ['user' => true, 'fk' => ['supplier_id' => 'suppliers']],
        'purchase_items' => ['user' => false, 'scope' => ['purchase_id', 'purchases'], 'fk' => ['purchase_id' => 'purchases', 'product_id' => 'products']],
        'sales' => ['user' => true, 'fk' => ['customer_id' => 'customers']],
        'sale_items' => ['user' => false, 'scope' => ['sale_id', 'sales'], 'fk' => ['sale_id' => 'sales', 'product_id' => 'products']],
        'receivable_payments' => ['user' => true, 'fk' => ['sale_id' => 'sales']],
        'payable_payments' => ['user' => true, 'fk' => ['purchase_id' => 'purchases']],
        'product_returns' => ['user' => true, 'fk' => ['sale_id' => 'sales', 'purchase_id' => 'purchases']],
        'product_return_items' => ['user' => false, 'scope' => ['product_return_id', 'product_returns'],
            'fk' => ['product_return_id' => 'product_returns', 'product_id' => 'products', 'sale_item_id' => 'sale_items', 'purchase_item_id' => 'purchase_items']],
        'stock_movements' => ['user' => true, 'fk' => ['product_id' => 'products']],
        'audit_logs' => ['user' => true, 'fk' => []],
    ];

    private const BUSINESS_FIELDS = ['business_name', 'owner_name', 'type', 'phone', 'address', 'description', 'started_at', 'notes', 'default_min_stock'];

    /** reference_type pergerakan stok -> tabel asal reference_id */
    private const STOCK_REF = [
        'purchase' => 'purchases', 'purchase_cancel' => 'purchases',
        'sale' => 'sales', 'sale_cancel' => 'sales',
        'sale_return' => 'product_returns', 'sale_return_cancel' => 'product_returns',
        'purchase_return' => 'product_returns', 'purchase_return_cancel' => 'product_returns',
    ];

    private const AUDIT_REF = [
        'purchase' => 'purchases', 'sale' => 'sales', 'product' => 'products', 'capital' => 'capitals',
        'expense' => 'expenses', 'drawing' => 'drawings', 'supplier' => 'suppliers', 'customer' => 'customers',
        'return' => 'product_returns',
    ];

    public static function export(User $user): array
    {
        $tables = [];
        foreach (self::TABLES as $table => $cfg) {
            $q = DB::table($table);
            if ($cfg['user']) {
                $q->where('user_id', $user->id);
            } else {
                [$col, $parent] = $cfg['scope'];
                $q->whereIn($col, DB::table($parent)->where('user_id', $user->id)->select('id'));
            }
            $tables[$table] = $q->orderBy('id')->get()->map(function ($row) {
                $a = (array) $row;
                unset($a['user_id']);
                return $a;
            })->all();
        }

        $business = DB::table('business_profiles')->where('user_id', $user->id)->first();
        $b = [];
        foreach (self::BUSINESS_FIELDS as $f) {
            $b[$f] = $business->$f ?? null;
        }

        return [
            'app' => 'DagangKu',
            'version' => 2,
            'created_at' => now()->toIso8601String(),
            'business' => $b,
            'tables' => $tables,
        ];
    }

    public static function counts(User $user): array
    {
        $out = [];
        foreach (['products', 'sales', 'purchases', 'expenses', 'customers', 'suppliers'] as $t) {
            $out[$t] = DB::table($t)->where('user_id', $user->id)->count();
        }
        return $out;
    }

    /** Pastikan struktur berkas aman sebelum dipakai. */
    public static function validate(mixed $payload): void
    {
        if (! is_array($payload) || ($payload['app'] ?? null) !== 'DagangKu' || ! isset($payload['tables']) || ! is_array($payload['tables'])) {
            throw new RuntimeException('Berkas bukan backup DagangKu yang valid.');
        }
        foreach ($payload['tables'] as $table => $rows) {
            if (! isset(self::TABLES[$table])) {
                continue; // tabel tidak dikenal diabaikan
            }
            if (! is_array($rows)) {
                throw new RuntimeException("Data tabel {$table} rusak.");
            }
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    throw new RuntimeException("Data tabel {$table} rusak.");
                }
                foreach ($row as $v) {
                    if (! is_null($v) && ! is_scalar($v)) {
                        throw new RuntimeException("Data tabel {$table} rusak.");
                    }
                }
            }
        }
    }

    /** Hapus seluruh data transaksi & master milik akun (urutan anak lebih dulu). */
    private static function wipe(User $user): void
    {
        foreach (array_reverse(array_keys(self::TABLES)) as $table) {
            $cfg = self::TABLES[$table];
            $q = DB::table($table);
            if ($cfg['user']) {
                $q->where('user_id', $user->id)->delete();
            } else {
                [$col, $parent] = $cfg['scope'];
                $q->whereIn($col, DB::table($parent)->where('user_id', $user->id)->select('id'))->delete();
            }
        }
    }

    public static function restore(User $user, array $payload): void
    {
        self::validate($payload);

        DB::transaction(function () use ($user, $payload) {
            self::wipe($user);
            $maps = [];

            foreach (self::TABLES as $table => $cfg) {
                $maps[$table] = [];
                $rows = $payload['tables'][$table] ?? [];
                $allowed = array_diff(Schema::getColumnListing($table), ['id', 'user_id']);

                foreach ($rows as $row) {
                    $oldId = $row['id'] ?? null;
                    $new = [];
                    foreach ($allowed as $col) {
                        if (array_key_exists($col, $row)) {
                            $new[$col] = $row[$col];
                        }
                    }
                    foreach ($cfg['fk'] as $col => $parent) {
                        if (($new[$col] ?? null) === null) {
                            continue;
                        }
                        $mapped = $maps[$parent][$new[$col]] ?? null;
                        if ($mapped === null) {
                            throw new RuntimeException("Berkas backup tidak konsisten ({$table}.{$col}).");
                        }
                        $new[$col] = $mapped;
                    }
                    if ($table === 'stock_movements') {
                        $ref = self::STOCK_REF[$new['reference_type'] ?? ''] ?? null;
                        $new['reference_id'] = ($ref && isset($new['reference_id'])) ? ($maps[$ref][$new['reference_id']] ?? null) : null;
                    }
                    if ($table === 'audit_logs') {
                        $ref = self::AUDIT_REF[$new['entity_type'] ?? ''] ?? null;
                        $new['entity_id'] = ($ref && isset($new['entity_id'])) ? ($maps[$ref][$new['entity_id']] ?? null) : null;
                    }
                    if ($cfg['user']) {
                        $new['user_id'] = $user->id;
                    }

                    $newId = DB::table($table)->insertGetId($new);
                    if ($oldId !== null) {
                        $maps[$table][$oldId] = $newId;
                    }
                }
            }

            $business = $payload['business'] ?? null;
            if (is_array($business)) {
                $fields = array_intersect_key($business, array_flip(self::BUSINESS_FIELDS));
                if (! empty($fields['business_name'])) {
                    DB::table('business_profiles')->where('user_id', $user->id)->update($fields);
                }
            }
        });
    }
}
