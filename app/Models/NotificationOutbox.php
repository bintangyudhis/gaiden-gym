<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
#[Fillable(['member_id','channel','recipient','template','message','dedupe_key','status','sent_at'])]
class NotificationOutbox extends Model {
    use HasFactory;
    protected $table = 'notification_outbox';
    protected function casts(): array { return ['sent_at'=>'datetime']; }
    public function member(): BelongsTo { return $this->belongsTo(Member::class); }
    public function scopePending($query){ return $query->where('status','pending'); }
}
