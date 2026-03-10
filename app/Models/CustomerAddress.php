<?php
// Lokasi: laravel_backend/app/Models/CustomerAddress.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerAddress extends Model {
    use HasFactory;
    protected $fillable = [
        'customer_id','label','recipient_name','phone',
        'address','city','province','postal_code','is_default',
    ];
    protected function casts(): array {
        return ['is_default' => 'boolean'];
    }

    public function customer() { return $this->belongsTo(Customer::class); }

    public function scopeDefault($q) { return $q->where('is_default', true); }
    public function scopeByCustomer($q, int $id) { return $q->where('customer_id', $id); }

    public function setAsDefault(): void {
        // Reset semua alamat customer, set ini jadi default
        static::where('customer_id', $this->customer_id)->update(['is_default' => false]);
        $this->update(['is_default' => true]);
    }

    public function getFullAddressAttribute(): string {
        return "{$this->address}, {$this->city}, {$this->province} {$this->postal_code}";
    }
}