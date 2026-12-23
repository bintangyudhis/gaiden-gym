<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class MemberPaymentController extends Controller {
    public function index(Request $request): JsonResponse {
        $member = $request->user()->member;
        if (! $member) { return response()->json(['message'=>'Akun ini belum terhubung ke data member.'], 422); }
        return response()->json(['data'=>$member->payments()->with('invoice:id,number')
            ->latest('id')->limit(50)->get()
            ->map(fn ($p)=>['id'=>$p->id,'reference'=>$p->reference,'amount'=>$p->amount,
                'method'=>$p->method,'status'=>$p->status,'status_label'=>$p->statusLabel(),
                'invoice_number'=>$p->invoice?->number,'paid_at'=>$p->paid_at?->toIso8601String()])]);
    }
}
