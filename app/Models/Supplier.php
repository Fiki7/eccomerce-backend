<?php
// Lokasi: laravel_backend/app/Models/Supplier.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = [
        'name','email','phone','address','city','province',
        'contact_person','bank_name','bank_account','notes','is_active',
    ];
    protected function casts(): array {
        return ['is_active' => 'boolean'];
    }

    public function products()   { return $this->hasMany(Product::class); }

    public function scopeActive($q)  { return $q->where('is_active', true); }
    public function scopeSearch($q, string $s) {
        return $q->where('name','like',"%$s%")->orWhere('email','like',"%$s%")->orWhere('contact_person','like',"%$s%");
    }
    public function getProductCountAttribute(): int {
        return $this->products()->count();
    }
}