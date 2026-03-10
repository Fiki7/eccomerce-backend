<?php
// Lokasi: laravel_backend/app/Models/ReviewVote.php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ReviewVote extends Pivot {
    use HasFactory;
    protected $table    = 'review_votes';
    public    $timestamps = true;
    protected $fillable = ['review_id','customer_id','is_helpful'];
    protected function casts(): array {
        return ['is_helpful' => 'boolean'];
    }

    public function review()   { return $this->belongsTo(Review::class); }
    public function customer() { return $this->belongsTo(Customer::class); }

    public function scopeHelpful($q)    { return $q->where('is_helpful', true); }
    public function scopeNotHelpful($q) { return $q->where('is_helpful', false); }
}