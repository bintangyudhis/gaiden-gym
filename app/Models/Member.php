<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['member_code', 'user_id', 'name', 'email', 'phone', 'gender', 'date_of_birth', 'address', 'joined_at', 'status'])]
class Member extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Member $member) {
            if (! $member->member_code) {
                $member->forceFill([
                    'member_code' => 'GG-'.str_pad((string) $member->id, 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joined_at' => 'date'
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** Membership yang sedang berjalan hari ini, bukan yang baru mulai nanti. */
    public function activeMembership(): ?Membership
    {
        return $this->membershipOn(now());
    }

    /** Membership aktif yang mencakup satu tanggal tertentu. */
    public function membershipOn(\DateTimeInterface $date): ?Membership
    {
        $day = \Illuminate\Support\Carbon::instance(\DateTime::createFromInterface($date))->toDateString();

        return $this->memberships()
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $day)
            ->whereDate('ends_at', '>=', $day)
            ->latest('ends_at')
            ->first();
    }

    /**
     * Membership aktif dengan tanggal akhir paling jauh, termasuk
     * perpanjangan yang belum mulai. Dipakai saat aktivasi supaya
     * masa baru menyambung sesudah masa terjauh, bukan menumpuk.
     */
    public function latestActiveMembership(): ?Membership
    {
        return $this->memberships()
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', now()->toDateString())
            ->latest('ends_at')
            ->first();
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function classBookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function bodyMeasurements(): HasMany
    {
        return $this->hasMany(BodyMeasurement::class);
    }

    public function personalTrainingSessions(): HasMany
    {
        return $this->hasMany(PersonalTrainingSession::class);
    }


}
