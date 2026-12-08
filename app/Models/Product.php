<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<\Database\Factories\ProductFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'category_id',
        'date',
        'description',
        'name',
        'offer_price',
        'price',
        'stock_quantity',
        'seller_id',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'offer_price' => 'decimal:2',
            'date' => 'date:Y-m-d',
            'stock_quantity' => 'integer',
            'seller_id' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function scopeManageableBy($query, User $user)
    {
        return $user->role?->role_type === 'Admin' ? $query : $query->where('seller_id', $user->id);
    }

    public function scopeOwnedBy($query, User $user)
    {
        return $query->where('seller_id', $user->id);
    }

    public function images()
    {
        return $this->hasMany(Image::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
