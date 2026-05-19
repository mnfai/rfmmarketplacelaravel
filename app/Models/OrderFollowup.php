<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderFollowup extends Model
{
    protected $table = 'order_followups';

    protected $fillable = [
        'order_id',
        'touchpoint',
        'status',
        'due_date',
        'notes',
        'completed_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date'     => 'date',
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function getDaysLeftAttribute(): int
    {
        return today()->diffInDays($this->due_date, false);
    }

    public function getTouchpointLabelAttribute(): string
    {
        return match ($this->touchpoint) {
            'shipped' => 'Paket Terkirim',
            'd14'     => '14 Hari Setelah Terima',
            'd35'     => '35 Hari Setelah Terima',
            default   => $this->touchpoint,
        };
    }

    public function getTouchpointShortAttribute(): string
    {
        return match ($this->touchpoint) {
            'shipped' => 'Paket Terkirim',
            'd14'     => '14 Hari',
            'd35'     => '35 Hari',
            default   => $this->touchpoint,
        };
    }

    public function getTouchpointColorAttribute(): array
    {
        return match ($this->touchpoint) {
            'shipped' => ['bg' => '#d6e0f4', 'color' => '#1a3a7a'],
            'd14'     => ['bg' => '#fef3c7', 'color' => '#92400e'],
            'd35'     => ['bg' => '#d4edda', 'color' => '#155724'],
            default   => ['bg' => '#e0e3e3', 'color' => '#3f4949'],
        };
    }

    public function getStatusColorAttribute(): array
    {
        return match ($this->status) {
            'pending'  => ['bg' => '#ffdad6', 'color' => '#93000a'],
            'done'     => ['bg' => '#d4edda', 'color' => '#155724'],
            'skipped'  => ['bg' => '#e0e3e3', 'color' => '#3f4949'],
            default    => ['bg' => '#e0e3e3', 'color' => '#3f4949'],
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'done'    => 'Selesai',
            'skipped' => 'Dilewati',
            default   => ucfirst($this->status),
        };
    }
}
