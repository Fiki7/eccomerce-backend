<?php
// Lokasi: laravel_backend/app/Models/TicketReply.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketReply extends Model {
    use HasFactory;
    protected $fillable = [
        'ticket_id','user_id','message','attachments','is_internal',
    ];
    protected function casts(): array {
        return [
            'attachments' => 'array',
            'is_internal' => 'boolean',
        ];
    }

    public function ticket() { return $this->belongsTo(SupportTicket::class); }
    public function user()   { return $this->belongsTo(User::class); }

    public function scopePublic($q)   { return $q->where('is_internal', false); }
    public function scopeInternal($q) { return $q->where('is_internal', true); }
    public function scopeLatest($q)   { return $q->orderByDesc('created_at'); }

    public function getIsAdminReplyAttribute(): bool {
        return $this->user?->isAdmin() ?? false;
    }
}