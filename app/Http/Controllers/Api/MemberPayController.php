<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;
/**
 * Member meminta tautan bayar online untuk invoice miliknya sendiri.
 * Balasan hanya token dan redirect_url Snap, status lunas ditentukan
 * notifikasi Midtrans, bukan halaman selesai di browser.
 */
class MemberPayController extends Controller {
    public function store(Request $request, Invoice $invoice, MidtransService $midtrans): JsonResponse {
        $member = $request->user()->member;
        if (! $member) {
            return response()->json(['message' => 'Akun ini belum terhubung ke data member.'], 422);
        }
        if ($invoice->member_id !== $member->id) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }
        try {
            $attempt = $midtrans->createAttempt($invoice);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
        return response()->json(['data' => [
            'order_id' => $attempt->order_id,
            'amount' => $attempt->amount,
            'snap_token' => $attempt->snap_token,
            'redirect_url' => $attempt->redirect_url,
            'expires_at' => $attempt->expires_at?->toIso8601String(),
            'client_key' => config('services.midtrans.client_key'),
            'is_production' => (bool) config('services.midtrans.is_production'),
        ]]);
    }
}
