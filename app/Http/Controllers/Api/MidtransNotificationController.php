<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\PaymentAttempt;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
/**
 * Notifikasi HTTP Midtrans. Signature SHA512 wajib cocok sebelum isi
 * apa pun dipercaya, dan handler idempoten karena Midtrans bisa
 * mengirim notifikasi yang sama lebih dari sekali.
 */
class MidtransNotificationController extends Controller {
    public function store(Request $request, MidtransService $midtrans): JsonResponse {
        $payload = $request->validate([
            'order_id' => ['required', 'string', 'max:80'],
            'status_code' => ['required', 'string', 'max:10'],
            'gross_amount' => ['required', 'string', 'max:30'],
            'signature_key' => ['required', 'string', 'max:200'],
            'transaction_status' => ['required', 'string', 'max:30'],
            'fraud_status' => ['nullable', 'string', 'max:20'],
            'payment_type' => ['nullable', 'string', 'max:40'],
        ]);
        if (! $midtrans->validSignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 401);
        }
        $attempt = PaymentAttempt::where('order_id', $payload['order_id'])->first();
        if (! $attempt) {
            // Tetap 200 supaya Midtrans tidak mengulang notifikasi asing,
            // tetapi tidak ada data lokal yang diubah.
            return response()->json(['message' => 'Order tidak dikenal, diabaikan.']);
        }
        $attempt = $midtrans->applyResult($attempt, $payload);
        return response()->json(['data' => [
            'order_id' => $attempt->order_id,
            'status' => $attempt->status,
            'invoice_status' => $attempt->invoice?->refresh()->status,
        ]]);
    }
}
