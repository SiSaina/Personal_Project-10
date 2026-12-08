<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'address_id',
        'status',
        'subtotal',
        'total',
        'placed_at',
        'payment_status',
        'payment_method',
        'fulfillment_status',
        'coupon_code',
        'discount_total',
        'inventory_restored_at',
        'shipped_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'placed_at' => 'datetime',
            'discount_total' => 'decimal:2',
            'inventory_restored_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeManageableBy($query, User $user)
    {
        if ($user->role?->role_type === 'Admin') {
            return $query;
        }

        return $query->ownedBy($user);
    }

    public function scopeOwnedBy($query, User $user)
    {
        return $query->whereHas('items.product', fn ($product) => $product->where('seller_id', $user->id))
            ->whereDoesntHave('items', fn ($items) => $items->whereDoesntHave('product', fn ($product) => $product->where('seller_id', $user->id)));
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
