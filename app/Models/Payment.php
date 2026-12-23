<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
#[Fillable(['invoice_id','member_id','reference','amount','method','status','gateway','paid_at','note'])]
class Payment extends Model {
    use HasFactory;
    protected function casts(): array { return ['amount'=>'integer','paid_at'=>'datetime']; }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function statusLabel(): string {
        return match($this->status){'confirmed'=>'Terkonfirmasi','pending'=>'Menunggu','failed'=>'Gagal','refunded'=>'Dikembalikan',default=>$this->status};
    }
    public function scopeConfirmed($query){ return $query->where('status','confirmed'); }
}
