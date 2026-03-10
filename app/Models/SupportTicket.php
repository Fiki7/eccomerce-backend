<?php
// Lokasi: laravel_backend/app/Models/SupportTicket.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupportTicket extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'ticket_number','user_id','assigned_to','subject',
        'message','status','priority','closed_at',
    ];
    protected function casts(): array {
        return ['closed_at' => 'datetime'];
    }

    public function user()       { return $this->belongsTo(User::class); }
    public function assignedTo() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function replies()    { return $this->hasMany(TicketReply::class, 'ticket_id'); }

    public function scopeOpen($q)       { return $q->where('status', 'open'); }
    public function scopeInProgress($q) { return $q->where('status', 'in_progress'); }
    public function scopeClosed($q)     { return $q->where('status', 'closed'); }
    public function scopeByPriority($q, string $p) { return $q->where('priority', $p); }
    public function scopeUnassigned($q) { return $q->whereNull('assigned_to'); }
    public function scopeSearch($q, string $s) {
        return $q->where('subject','like',"%$s%")->orWhere('ticket_number','like',"%$s%");
    }

    public function getIsOpenAttribute(): bool   { return $this->status === 'open'; }
    public function getIsClosedAttribute(): bool { return $this->status === 'closed'; }
    public function getReplyCountAttribute(): int { return $this->replies()->count(); }

    public function close(): void {
        $this->update(['status' => 'closed', 'closed_at' => now()]);
    }
}