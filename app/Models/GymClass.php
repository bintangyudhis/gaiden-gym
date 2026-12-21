<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['trainer_id', 'name', 'description', 'day_of_week', 'starts_at', 'ends_at', 'capacity', 'is_active'])]
class GymClass extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'capacity' => 'integer',
            'is_active' => 'boolean'
        ];
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    /** Tanggal sesi berikutnya untuk kelas mingguan ini, termasuk hari ini. */
    public function nextSessionDate(): \Illuminate\Support\Carbon
    {
        $date = now()->startOfDay();
        while ((int) $date->isoFormat('E') !== $this->day_of_week) {
            $date->addDay();
        }

        return $date;
    }

    public function seatsLeftOn(string $date): int
    {
        $taken = $this->bookings()
            ->whereDate('booking_date', $date)
            ->where('status', 'booked')
            ->count();

        return max(0, $this->capacity - $taken);
    }

    public function dayName(): string
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'][$this->day_of_week] ?? '-';
    }


}
