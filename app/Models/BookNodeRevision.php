<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookNodeRevision extends Model
{
    protected $fillable = [
        'book_id',
        'node_id',
        'node_title',
        'node_type',
        'action',
        'before_snapshot',
        'after_snapshot',
        'changed_by',
    ];

    protected function casts(): array
    {
        return [
            'before_snapshot' => 'array',
            'after_snapshot' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
