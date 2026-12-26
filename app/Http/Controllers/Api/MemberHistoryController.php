<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberHistoryController extends Controller
{
    public function invoices(Request $request): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        return response()->json(['data' => $member->invoices()
            ->latest('id')->limit(50)
            ->get(['id', 'number', 'amount', 'status', 'due_date', 'paid_at', 'payment_method'])
            ->map(fn ($i) => [
                'id' => $i->id, 'number' => $i->number, 'amount' => $i->amount,
                'status' => $i->status, 'status_label' => $i->statusLabel(),
                'is_overdue' => $i->isOverdue(), 'days_overdue' => $i->daysOverdue(),
                'due_date' => $i->due_date?->toDateString(),
                'paid_at' => $i->paid_at?->toIso8601String(), 'payment_method' => $i->payment_method,
                'paid_amount' => $i->paidAmount(), 'balance' => $i->balance(),
                'online_payment' => ($attempt = $i->activePaymentAttempt()) ? [
                    'order_id' => $attempt->order_id,
                    'redirect_url' => $attempt->redirect_url,
                    'expires_at' => $attempt->expires_at?->toIso8601String(),
                ] : null,
            ])]);
    }

    public function checkIns(Request $request): JsonResponse
    {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }

        return response()->json(['data' => $member->checkIns()
            ->latest('checked_in_at')->limit(50)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'checked_in_at' => $c->checked_in_at->toIso8601String(),
                'checked_out_at' => $c->checked_out_at?->toIso8601String(),
                'method' => $c->method,
            ])]);
    }
}
