<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookProposal extends Model
{
    protected $fillable = [
        'author_name',
        'author_email',
        'book_title',
        'book_subtitle',
        'book_category',
        'author_editor_information',
        'overview_scope',
        'table_of_contents',
        'target_readership',
        'completion_date',
        'proposal_document_path',
        'proposal_document_original_name',
        'status',
        'editor_notified_at',
        'author_receipt_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'completion_date' => 'date',
            'editor_notified_at' => 'datetime',
            'author_receipt_sent_at' => 'datetime',
        ];
    }
}
