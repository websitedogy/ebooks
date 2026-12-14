<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookNode extends Model
{
    protected $fillable = [
        'book_id',
        'parent_id',
        'node_type',
        'title',
        'slug',
        'sort_order',
        'depth',
        'content_html',
        'references_html',
        'chapter_number',
        'subtitle',
        'page_start',
        'page_end',
        'abstract',
        'keywords',
        'citation_author',
        'citation_publication_date',
        'citation_doi',
        'citation_pdf_url',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'depth' => 'integer',
            'chapter_number' => 'integer',
            'page_start' => 'integer',
            'page_end' => 'integer',
            'keywords' => 'array',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(BookMedia::class);
    }

    public function contributors(): HasMany
    {
        return $this->hasMany(BookContributor::class)->orderBy('contributor_order');
    }

    public function authors(): HasMany
    {
        return $this->contributors()->where('role', 'author');
    }

    public function chapterRoot(): self
    {
        $chapter = $this;
        while ($chapter->parent_id !== null) {
            $chapter = $chapter->parent()->firstOrFail();
        }

        return $chapter;
    }
}
