<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    protected $fillable = [
        'username',
        'platform',
        'name',
        'phone',
        'tag',
        'rfm_r',
        'rfm_f',
        'rfm_m',
        'rfm_score',
        'rfm_segment',
        'is_top_spender',
        'total_orders',
        'total_spend',
        'last_order_at',
        'last_product',
    ];

    protected function casts(): array
    {
        return [
            'last_order_at'  => 'date',
            'is_top_spender' => 'boolean',
            'total_orders'   => 'integer',
            'total_spend'    => 'integer',
            'rfm_r'          => 'integer',
            'rfm_f'          => 'integer',
            'rfm_m'          => 'integer',
        ];
    }

    public function followUp(): HasOne
    {
        return $this->hasOne(FollowUp::class);
    }

    public function orders()
    {
        return Order::where('customer_username', $this->username)
            ->where('platform', $this->platform)
            ->orderByDesc('ordered_at');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?? $this->username;
    }

    public function getMaskedUsernameAttribute(): string
    {
        $username = $this->username;
        $len = strlen($username);
        if ($len <= 4) {
            return $username . '***';
        }
        return substr($username, 0, max(4, (int)($len * 0.6))) . '***';
    }

    public function getTagLabelAttribute(): string
    {
        return match ($this->tag) {
            'new'     => 'New',
            'repeat'  => 'Repeat',
            'vip'     => 'VIP',
            'at_risk' => 'At Risk',
            'lost'    => 'Lost',
            default   => ucfirst($this->tag),
        };
    }

    public function getSegmentLabelAttribute(): string
    {
        return match ($this->rfm_segment) {
            'champion'    => 'Champion',
            'loyal'       => 'Loyal',
            'top_spender' => 'Top Spender',
            'at_risk'     => 'At Risk',
            'lost'        => 'Lost',
            'new'         => 'New',
            'repeat'      => 'Repeat',
            default       => ucfirst($this->rfm_segment ?? ''),
        };
    }
}
