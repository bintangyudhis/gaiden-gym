<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

#[Fillable(['closed_on', 'name', 'note'])]
class ClosureDay extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['closed_on' => 'date'];
    }

    public static function onDate(string|Carbon $date): ?self
    {
        $day = $date instanceof Carbon ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return static::query()->whereDate('closed_on', $day)->first();
    }

    public static function isClosedOn(string|Carbon $date): bool
    {
        return static::onDate($date) !== null;
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('closed_on', '>=', now()->toDateString())->orderBy('closed_on');
    }
}
