<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    protected $fillable = [
        'platform',
        'filename',
        'rows_processed',
        'rows_imported',
        'rows_skipped',
        'new_customers',
        'updated_customers',
        'errors',
        'order_ids',
        'imported_by',
    ];

    protected function casts(): array
    {
        return [
            'errors'           => 'array',
            'order_ids'        => 'array',
            'rows_processed'   => 'integer',
            'rows_imported'    => 'integer',
            'rows_skipped'     => 'integer',
            'new_customers'    => 'integer',
            'updated_customers'=> 'integer',
        ];
    }

    public function importedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    // Alias used by view templates
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
