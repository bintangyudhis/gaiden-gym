<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
/**
 * Callback gateway pembayaran. Tanda tangan HMAC SHA256 atas isi mentah
 * permintaan wajib cocok sebelum data apa pun dipercaya.
 */
class PaymentWebhookController extends Controller {
    public function store(Request $request, PaymentService $service): JsonResponse {
        $secret = (string) config('services.payment.webhook_secret');
        $signature = (string) $request->header('X-Gaiden-Signature', '');
        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return response()->json(['message'=>'Tanda tangan tidak valid.'], 401);
        }
        $data = $request->validate([
            'invoice_number'=>['required','string','max:50'],
            'reference'=>['required','string','max:80'],
            'amount'=>['required','integer','min:1'],
            'gateway'=>['nullable','string','max:40'],
            'status'=>['nullable','in:confirmed,pending,failed'],
        ]);
        if (($data['status'] ?? 'confirmed') !== 'confirmed') {
            return response()->json(['message'=>'Status dicatat, belum terkonfirmasi.']);
        }
        $invoice = Invoice::where('number', $data['invoice_number'])->first();
        if (! $invoice) { return response()->json(['message'=>'Invoice tidak ditemukan.'], 404); }
        try {
            $payment = $service->record($invoice, (int) $data['amount'], 'gateway', $data['reference'], $data['gateway'] ?? 'gateway');
        } catch (InvalidArgumentException $e) {
            return response()->json(['message'=>$e->getMessage()], 422);
        }
        return response()->json(['data'=>['reference'=>$payment->reference,'status'=>$payment->status,
            'invoice_status'=>$invoice->refresh()->status,'balance'=>$invoice->balance()]]);
    }
}
