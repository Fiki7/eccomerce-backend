<?php
// Lokasi: laravel_backend/app/Models/Transaction.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'transaction_number','type','category','amount',
        'description','order_id','payment_id','created_by','notes','metadata',
    ];
    protected function casts(): array {
        return [
            'amount'   => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function order()     { return $this->belongsTo(Order::class); }
    public function payment()   { return $this->belongsTo(Payment::class); }
    public function createdBy() { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeIncome($q)    { return $q->where('type', 'income'); }
    public function scopeExpense($q)   { return $q->where('type', 'expense'); }
    public function scopeByCategory($q, string $cat) { return $q->where('category', $cat); }
    public function scopeThisMonth($q) {
        return $q->whereYear('created_at', now()->year)
                 ->whereMonth('created_at', now()->month);
    }
    public function scopeDateRange($q, string $from, string $to) {
        return $q->whereBetween('created_at', [$from, $to]);
    }

    public function getIsIncomeAttribute(): bool  { return $this->type === 'income'; }
    public function getIsExpenseAttribute(): bool { return $this->type === 'expense'; }
}