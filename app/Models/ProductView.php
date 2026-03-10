<?php
// Lokasi: laravel_backend/app/Models/ProductView.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductView extends Model {
    use HasFactory;
    public    $timestamps  = false;
    protected $fillable    = [
        'product_id','customer_id','session_id','ip_address','source','viewed_at',
    ];
    protected function casts(): array {
        return ['viewed_at' => 'datetime'];
    }

    public function product()  { return $this->belongsTo(Product::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public function scopeToday($q) { return $q->whereDate('viewed_at', today()); }
    public function scopeThisMonth($q) { return $q->whereMonth('viewed_at', now()->month); }
    public function scopeBySource($q, string $src) { return $q->where('source', $src); }
}