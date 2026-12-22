<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'discount_percent', 'valid_from', 'valid_until', 'max_uses', 'used_count', 'is_active'])]
class Coupon extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Kode selalu disimpan huruf besar supaya tidak ada duplikat beda kapital. */
    protected function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    public function isUsableOn(\DateTimeInterface $date): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->valid_from && $date < $this->valid_from->startOfDay()) {
            return false;
        }
        if ($this->valid_until && $date > $this->valid_until->endOfDay()) {
            return false;
        }

        return $this->max_uses === null || $this->used_count < $this->max_uses;
    }

    /** Harga sesudah diskon, dibulatkan ke rupiah penuh. */
    public function discountedPrice(int $price): int
    {
        return (int) round($price * (100 - $this->discount_percent) / 100);
    }
}
