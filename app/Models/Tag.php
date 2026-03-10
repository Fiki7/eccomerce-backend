<?php
// Lokasi: laravel_backend/app/Models/Tag.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model {
    use HasFactory;
    protected $fillable = ['name', 'slug', 'color'];

    public function products() {
        return $this->belongsToMany(Product::class, 'product_tags');
    }

    public function scopeSearch($q, string $s) { return $q->where('name','like',"%$s%"); }
}