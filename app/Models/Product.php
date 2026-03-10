<?php
// app/Models/Product.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['name','slug','description','sku','price','compare_price','cost_price','stock','min_stock','weight','category_id','supplier_id','images','attributes','status','is_featured','created_by'];
    protected function casts(): array {
        return ['images' => 'array', 'attributes' => 'array', 'is_featured' => 'boolean', 'price' => 'decimal:2', 'compare_price' => 'decimal:2', 'cost_price' => 'decimal:2'];
    }
    public function category() { return $this->belongsTo(Category::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }
    public function inventoryLogs() { return $this->hasMany(InventoryLog::class); }
    public function scopeActive($q) { return $q->where('status', 'active'); }
    public function scopeSearch($q, $s) { return $q->where('name','like',"%$s%")->orWhere('sku','like',"%$s%"); }
    public function scopeLowStock($q) { return $q->whereRaw('stock <= min_stock AND stock > 0'); }
    public function scopeOutOfStock($q) { return $q->where('stock', 0); }
    public function variants()    { return $this->hasMany(ProductVariant::class); }
    public function tags()        { return $this->belongsToMany(Tag::class, 'product_tags'); }
    public function views()       { return $this->hasMany(ProductView::class); }
    public function reviews()     { return $this->hasMany(Review::class); }
    public function flashItems()  { return $this->hasMany(FlashSaleItem::class); }
    public function wishlists()   { return $this->hasMany(Wishlist::class); }
}