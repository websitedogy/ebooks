<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookMedia extends Model
{
    public const WORD_DOCUMENT_MIME_TYPES = [
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    protected $fillable = [
        'book_id',
        'book_node_id',
        'storage_path',
        'mime_type',
        'original_name',
        'alt_text',
        'size_bytes',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(BookNode::class, 'book_node_id');
    }
}
