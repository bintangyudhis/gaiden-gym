<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['member_id', 'membership_id', 'number', 'amount', 'status', 'due_date', 'paid_at', 'payment_method'])]
class Invoice extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'due_date' => 'date',
            'paid_at' => 'datetime'
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    /** Percobaan bayar online yang masih bisa dipakai member. */
    public function activePaymentAttempt(): ?PaymentAttempt
    {
        return $this->paymentAttempts()->pending()
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')->first();
    }

    /** Total pembayaran terkonfirmasi, termasuk cicilan. */
    public function paidAmount(): int
    {
        // Pakai agregat yang sudah dimuat withSum bila ada, supaya
        // daftar invoice tidak menembak query per baris.
        if (array_key_exists('confirmed_payments_sum_amount', $this->attributes)) {
            return (int) $this->attributes['confirmed_payments_sum_amount'];
        }

        return (int) $this->payments()->confirmed()->sum('amount');
    }

    public function balance(): int
    {
        return max(0, $this->amount - $this->paidAmount());
    }

    public function isPartiallyPaid(): bool
    {
        $paid = $this->paidAmount();
        return $paid > 0 && $paid < $this->amount;
    }

    /** Lewat jatuh tempo berarti belum dibayar dan tanggalnya sudah lewat. */
    public function isOverdue(): bool
    {
        return $this->status === 'unpaid'
            && $this->due_date !== null
            && $this->due_date->lt(now()->startOfDay());
    }

    public function daysOverdue(): int
    {
        return $this->isOverdue()
            ? (int) $this->due_date->diffInDays(now()->startOfDay())
            : 0;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isOverdue() => 'Lewat jatuh tempo',
            $this->status === 'paid' => 'Lunas',
            $this->status === 'void' => 'Dibatalkan',
            $this->isPartiallyPaid() => 'Dicicil',
            default => 'Belum dibayar',
        };
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'unpaid')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString());
    }
}
