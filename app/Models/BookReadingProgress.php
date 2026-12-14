<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReadingProgress extends Model
{
    protected $fillable = [
        'user_id',
        'book_id',
        'book_node_id',
        'progress_percent',
        'scroll_position',
        'last_read_at',
    ];

    protected function casts(): array
    {
        return [
            'progress_percent' => 'integer',
            'scroll_position' => 'integer',
            'last_read_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(BookNode::class, 'book_node_id');
    }
}
