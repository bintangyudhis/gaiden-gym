<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
#[Fillable(['invoice_id','gateway','order_id','amount','snap_token','redirect_url','status','payment_type','expires_at','settled_at'])]
class PaymentAttempt extends Model {
    use HasFactory;
    protected function casts(): array {
        return ['amount'=>'integer','expires_at'=>'datetime','settled_at'=>'datetime'];
    }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function statusLabel(): string {
        return match($this->status){
            'pending'=>'Menunggu bayar','settled'=>'Lunas','expired'=>'Kedaluwarsa',
            'failed'=>'Gagal','cancelled'=>'Dibatalkan',default=>$this->status};
    }
    public function isExpired(): bool {
        return $this->status === 'pending' && $this->expires_at !== null && $this->expires_at->isPast();
    }
    public function scopePending($query){ return $query->where('status','pending'); }
}
