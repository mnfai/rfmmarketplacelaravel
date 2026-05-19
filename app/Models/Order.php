<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'platform',
        'customer_username',
        'customer_name',
        'customer_phone',
        'product_name',
        'quantity',
        'total_amount',
        'order_status',
        'delivery_status',
        'shipped_date',
        'delivery_date',
        'ordered_at',
    ];

    protected function casts(): array
    {
        return [
            'shipped_date'  => 'date',
            'delivery_date' => 'date',
            'ordered_at'    => 'date',
            'total_amount'  => 'integer',
            'quantity'      => 'integer',
        ];
    }

    public function followups(): HasMany
    {
        return $this->hasMany(OrderFollowup::class);
    }

    public function customer()
    {
        return Customer::where('username', $this->customer_username)
            ->where('platform', $this->platform)
            ->first();
    }
}
