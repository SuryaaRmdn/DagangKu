<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Isolasi data: setiap query otomatis dibatasi ke user yang sedang login,
 * dan user_id diisi dari sesi login (bukan dari input browser).
 * Route model binding ikut terbatasi -> data milik akun lain = 404.
 */
trait OwnedByUser
{
    protected static function bootOwnedByUser(): void
    {
        static::addGlobalScope('owner', function (Builder $q) {
            if (Auth::check()) {
                $q->where($q->getModel()->getTable() . '.user_id', Auth::id());
            }
        });

        static::creating(function ($model) {
            if (empty($model->user_id) && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    public function scopeCompleted(Builder $q): Builder
    {
        return $q->where($this->getTable() . '.status', 'completed');
    }

    /**
     * Filter rentang tanggal (inklusif). Memakai whereDate karena kolom tanggal
     * di SQLite tersimpan sebagai "2026-11-30 00:00:00"; whereBetween biasa
     * akan melewatkan transaksi pada tanggal akhir.
     */
    public function scopeBetweenDates(Builder $q, string $from, string $to, string $column = 'date'): Builder
    {
        $col = $this->getTable() . '.' . $column;
        return $q->whereDate($col, '>=', $from)->whereDate($col, '<=', $to);
    }
}
