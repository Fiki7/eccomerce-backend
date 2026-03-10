<?php
// app/Models/Payment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_number',
        'order_id',
        'customer_id',
        'created_by',
        'payment_method',
        'payment_provider',
        'payment_channel',
        'amount',
        'fee',
        'total_amount',
        'payment_code',
        'qr_string',
        'qr_url',
        'status',
        'expired_at',
        'paid_at',
        'reference_number',
        'settlement_number',
        'payment_response',
        'notes',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'fee'              => 'decimal:2',
        'total_amount'     => 'decimal:2',
        'expired_at'       => 'datetime',
        'paid_at'          => 'datetime',
        'payment_response' => 'array',
    ];

    // ── Relationships ──────────────────────────────────────────────────────
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs()
    {
        return $this->hasMany(PaymentLog::class);
    }

    // ── Scopes ─────────────────────────────────────────────────────────────
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'pending')
                     ->where('expired_at', '<', now());
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    // ── Accessors ──────────────────────────────────────────────────────────
    public function getIsExpiredAttribute(): bool
    {
        return $this->status === 'pending' && now()->isAfter($this->expired_at);
    }

    public function getSecondsLeftAttribute(): int
    {
        if ($this->status !== 'pending') return 0;
        $diff = now()->diffInSeconds($this->expired_at, false);
        return max(0, $diff);
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending'   => 'Menunggu Pembayaran',
            'paid'      => 'Lunas',
            'expired'   => 'Kadaluarsa',
            'failed'    => 'Gagal',
            'cancelled' => 'Dibatalkan',
            'refunded'  => 'Dikembalikan',
            default     => $this->status,
        };
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    public static function generateNumber(): string
    {
        $last = self::withTrashed()->latest()->first();
        $next = $last ? (int) substr($last->payment_number, -4) + 1 : 1;
        return 'PAY-' . date('Y') . '-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public static function getFee(string $method): float
    {
        return match($method) {
            'GoPay', 'OVO', 'Dana', 'ShopeePay', 'LinkAja' => 1500,
            'Visa / Mastercard', 'JCB'                      => 2000,
            default                                          => 0,
        };
    }
}