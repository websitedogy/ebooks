<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookContributor extends Model
{
    protected $fillable = [
        'book_id',
        'book_node_id',
        'role',
        'full_name',
        'first_name',
        'last_name',
        'contributor_order',
        'orcid_id',
        'institution',
        'department',
        'city',
        'state',
        'country',
        'email',
        'biography',
        'corresponding_author',
    ];

    protected function casts(): array
    {
        return [
            'contributor_order' => 'integer',
            'corresponding_author' => 'boolean',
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

    public function publicMetadata(): array
    {
        return $this->only([
            'full_name',
            'first_name',
            'last_name',
            'contributor_order',
            'orcid_id',
            'institution',
            'department',
            'city',
            'state',
            'country',
            'email',
            'biography',
            'corresponding_author',
        ]);
    }
}
