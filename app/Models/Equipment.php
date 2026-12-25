<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['code', 'name', 'category', 'quantity', 'status', 'location', 'purchased_at', 'last_maintained_at', 'maintenance_interval_days', 'note'])]
class Equipment extends Model
{
    use HasFactory;

    protected $table = 'equipment';

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'maintenance_interval_days' => 'integer',
            'purchased_at' => 'date',
            'last_maintained_at' => 'date',
        ];
    }

    public function statusLabel(): string
    {
        return [
            'available' => 'Siap pakai',
            'maintenance' => 'Sedang dirawat',
            'broken' => 'Rusak',
            'retired' => 'Tidak dipakai lagi',
        ][$this->status] ?? $this->status;
    }

    /** Tanggal perawatan berikutnya, dari perawatan terakhir atau tanggal beli. */
    public function nextMaintenanceDue(): ?Carbon
    {
        $base = $this->last_maintained_at ?? $this->purchased_at;

        return $base?->copy()->addDays($this->maintenance_interval_days);
    }

    public function isMaintenanceDue(?Carbon $on = null): bool
    {
        if ($this->status === 'retired') {
            return false;
        }
        $due = $this->nextMaintenanceDue();

        return $due === null || $due->lte(($on ?? now())->copy()->startOfDay());
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }
}
