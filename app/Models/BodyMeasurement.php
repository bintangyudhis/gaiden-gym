<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['member_id', 'measured_on', 'weight_kg', 'height_cm', 'body_fat_percent', 'muscle_mass_kg', 'waist_cm', 'note'])]
class BodyMeasurement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'measured_on' => 'date',
            'weight_kg' => 'float',
            'height_cm' => 'float',
            'body_fat_percent' => 'float',
            'muscle_mass_kg' => 'float',
            'waist_cm' => 'float',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** Indeks massa tubuh, null bila tinggi belum dicatat. */
    public function bmi(): ?float
    {
        if (! $this->height_cm || $this->height_cm <= 0) {
            return null;
        }
        $meter = $this->height_cm / 100;

        return round($this->weight_kg / ($meter * $meter), 1);
    }

    public function bmiLabel(): ?string
    {
        $bmi = $this->bmi();
        if ($bmi === null) {
            return null;
        }

        return match (true) {
            $bmi < 18.5 => 'Kurus',
            $bmi < 25 => 'Normal',
            $bmi < 30 => 'Berlebih',
            default => 'Obesitas',
        };
    }
}
