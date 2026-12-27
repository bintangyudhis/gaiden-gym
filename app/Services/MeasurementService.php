<?php

namespace App\Services;

use App\Models\BodyMeasurement;
use App\Models\Member;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class MeasurementService
{
    /**
     * Catat pengukuran badan member. Satu catatan per hari, mencatat
     * lagi di hari yang sama berarti mengoreksi catatan hari itu.
     */
    public function record(Member $member, array $data): BodyMeasurement
    {
        $measuredOn = Carbon::parse($data['measured_on'] ?? now()->toDateString());
        if ($measuredOn->isFuture()) {
            throw new InvalidArgumentException('Tanggal pengukuran tidak boleh di masa depan.');
        }
        $this->checkRange('Berat badan', $data['weight_kg'] ?? null, 20, 400, true);
        $this->checkRange('Tinggi badan', $data['height_cm'] ?? null, 100, 250);
        $this->checkRange('Persentase lemak', $data['body_fat_percent'] ?? null, 1, 70);
        $this->checkRange('Massa otot', $data['muscle_mass_kg'] ?? null, 5, 150);
        $this->checkRange('Lingkar pinggang', $data['waist_cm'] ?? null, 30, 250);

        $existing = BodyMeasurement::query()
            ->where('member_id', $member->id)
            ->whereDate('measured_on', $measuredOn->toDateString())
            ->first();
        $attributes = [
            'weight_kg' => $data['weight_kg'],
            'height_cm' => $data['height_cm'] ?? null,
            'body_fat_percent' => $data['body_fat_percent'] ?? null,
            'muscle_mass_kg' => $data['muscle_mass_kg'] ?? null,
            'waist_cm' => $data['waist_cm'] ?? null,
            'note' => $data['note'] ?? null,
        ];
        if ($existing) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return BodyMeasurement::create($attributes + [
            'member_id' => $member->id,
            'measured_on' => $measuredOn->toDateString(),
        ]);
    }

    /** Ringkasan progres dari catatan pertama ke catatan terakhir. */
    public function progress(Member $member): array
    {
        // Hanya catatan pertama, terakhir, dan jumlahnya yang
        // dibutuhkan, riwayat penuh tidak perlu dimuat.
        $first = $member->bodyMeasurements()->oldest('measured_on')->first();
        $latest = $member->bodyMeasurements()->latest('measured_on')->first();

        return [
            'count' => $member->bodyMeasurements()->count(),
            'first_on' => $first?->measured_on->toDateString(),
            'latest_on' => $latest?->measured_on->toDateString(),
            'weight_change_kg' => $first && $latest
                ? round($latest->weight_kg - $first->weight_kg, 2) : null,
            'bmi_change' => $first?->bmi() !== null && $latest?->bmi() !== null
                ? round($latest->bmi() - $first->bmi(), 1) : null,
            'latest_bmi' => $latest?->bmi(),
            'latest_bmi_label' => $latest?->bmiLabel(),
        ];
    }

    private function checkRange(string $label, mixed $value, float $min, float $max, bool $required = false): void
    {
        if ($value === null || $value === '') {
            if ($required) {
                throw new InvalidArgumentException($label.' wajib diisi.');
            }

            return;
        }
        if (! is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            throw new InvalidArgumentException(sprintf('%s harus antara %s dan %s.', $label, $min, $max));
        }
    }
}
