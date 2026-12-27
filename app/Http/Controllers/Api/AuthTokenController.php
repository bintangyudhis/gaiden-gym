<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthTokenController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();
        // Hash dummy supaya waktu respons tidak membocorkan
        // apakah email terdaftar atau tidak.
        $hash = $user?->password ?? '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (! $user || ! Hash::check($data['password'], $hash)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau kata sandi salah.'],
            ]);
        }

        $device = $data['device_name'] ?? 'api';
        // Login ulang di perangkat yang sama mencabut token lamanya,
        // dan token baru berlaku 30 hari, bukan selamanya.
        $user->tokens()->where('name', $device)->delete();

        return response()->json([
            'token' => $user->createToken($device, ['*'], now()->addDays(30))->plainTextToken,
            'expires_at' => now()->addDays(30)->toIso8601String(),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }
}
