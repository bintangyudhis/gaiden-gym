<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
#[Fillable(['member_id','channel','recipient','template','message','dedupe_key','status','sent_at','attempts','last_error','next_retry_at'])]
class NotificationOutbox extends Model {
    use HasFactory;
    protected $table = 'notification_outbox';
    public const MAX_ATTEMPTS = 5;
    protected function casts(): array {
        return ['sent_at'=>'datetime','next_retry_at'=>'datetime','attempts'=>'integer'];
    }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function statusLabel(): string {
        return match($this->status){
            'pending'=>'Menunggu kirim','sending'=>'Sedang dikirim','sent'=>'Terkirim','failed'=>'Gagal kirim',
            default=>$this->status};
    }
    public function scopePending($query){ return $query->where('status','pending'); }
    /** Antrean yang sudah waktunya dicoba kirim lagi. */
    public function scopeDue($query){
        return $query->pending()
            ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', now()));
    }
}
