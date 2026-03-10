<?php
// Lokasi: laravel_backend/app/Models/Cart.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model {
    use HasFactory;
    protected $fillable = [
        'customer_id','session_id','subtotal','discount_amount','voucher_code','expires_at',
    ];
    protected function casts(): array {
        return [
            'subtotal'        => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'expires_at'      => 'datetime',
        ];
    }

    public function customer() { return $this->belongsTo(Customer::class); }
    public function items()    { return $this->hasMany(CartItem::class); }

    public function scopeActive($q)     { return $q->where('expires_at', '>', now()); }
    public function scopeExpired($q)    { return $q->where('expires_at', '<=', now()); }
    public function scopeBySession($q, string $sid) { return $q->where('session_id', $sid); }

    public function getTotalAttribute(): float {
        return $this->subtotal - $this->discount_amount;
    }
    public function getItemCountAttribute(): int {
        return $this->items()->sum('quantity');
    }
    public function isExpired(): bool {
        return $this->expires_at && $this->expires_at->isPast();
    }
    public function recalculate(): void {
        $subtotal = $this->items()->sum(\DB::raw('quantity * unit_price'));
        $this->update(['subtotal' => $subtotal]);
    }
}