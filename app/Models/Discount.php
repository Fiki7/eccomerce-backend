<?php
// app/Models/Discount.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'type', 'value', 'starts_at', 'ends_at', 'usage_limit', 'status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function usages()
    {
        return $this->hasMany(DiscountUsage::class);
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class, 'order_discounts')->withPivot('discount_amount');
    }
}
