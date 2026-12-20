<?php

namespace App\Http\Controllers;

use App\Models\GymClass;
use App\Models\MembershipPackage;
use App\Models\Trainer;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'packages' => MembershipPackage::active()->get(),
            'classes' => GymClass::query()
                ->with('trainer')
                ->where('is_active', true)
                ->orderBy('day_of_week')
                ->orderBy('starts_at')
                ->get(),
            'trainers' => Trainer::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
