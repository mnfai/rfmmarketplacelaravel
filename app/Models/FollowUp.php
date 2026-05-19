<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    protected $table = 'follow_ups';

    protected $fillable = [
        'customer_id',
        'contact_status',
        'segment',
        'last_segment_at',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'last_segment_at' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getContactStatusLabelAttribute(): string
    {
        return match ($this->contact_status) {
            'belum_dihubungi'  => 'Belum Dihubungi',
            'sudah_dihubungi'  => 'Sudah Dihubungi',
            'menunggu_balasan' => 'Menunggu Balasan',
            'terkontak'        => 'Terkontak',
            'tidak_responsif'  => 'Tidak Responsif',
            default            => $this->contact_status,
        };
    }

    public function getContactStatusColorAttribute(): array
    {
        return match ($this->contact_status) {
            'belum_dihubungi'  => ['bg' => '#ffdad6', 'color' => '#93000a'],
            'sudah_dihubungi'  => ['bg' => '#d6e0f4', 'color' => '#1a3a7a'],
            'menunggu_balasan' => ['bg' => '#e0e3e3', 'color' => '#3f4949'],
            'terkontak'        => ['bg' => '#d4edda', 'color' => '#155724'],
            'tidak_responsif'  => ['bg' => '#ffeaa7', 'color' => '#6e3815'],
            default            => ['bg' => '#e0e3e3', 'color' => '#3f4949'],
        };
    }
}
