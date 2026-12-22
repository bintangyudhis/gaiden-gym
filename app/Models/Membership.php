<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['member_id', 'membership_package_id', 'starts_at', 'ends_at', 'status', 'frozen_at', 'freeze_days_total', 'price_paid'])]
class Membership extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'frozen_at' => 'date',
            'freeze_days_total' => 'integer',
            'price_paid' => 'integer'
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function membershipPackage(): BelongsTo
    {
        return $this->belongsTo(MembershipPackage::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(MembershipReminder::class);
    }

    public function daysRemaining(): int
    {
        return max(0, now()->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }

    public function scopeExpiringWithin($query, int $days)
    {
        return $query->where('status', 'active')
            ->whereDate('ends_at', '>=', now()->toDateString())
            ->whereDate('ends_at', '<=', now()->addDays($days)->toDateString());
    }

    public function isActiveOn(\DateTimeInterface $date): bool
    {
        return $this->status === 'active'
            && $this->starts_at->lte($date)
            && $this->ends_at->gte($date);
    }


}
