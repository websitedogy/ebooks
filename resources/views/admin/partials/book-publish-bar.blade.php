@php($hasChapters = $book->nodes()->exists())
@php($doiPrefix = $book->doi_prefix ?: \App\Models\PublisherSetting::current()->doi_prefix)
@php($missingRequirements = array_values(array_filter([
    ! $hasChapters ? 'Add at least one chapter' : null,
    $book->book_type === 'authored' && blank($book->doi) ? 'Save a Book DOI starting with '.$doiPrefix.'/ in Book Details' : null,
    $book->book_type === 'authored' && ! $book->authors()->exists() ? 'Add at least one book author in Book Details' : null,
    $book->book_type === 'edited' && ! $book->editors()->exists() ? 'Add at least one volume editor in Book Details' : null,
])))
<div class="card" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;padding:16px 20px;margin:14px 0">
    <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <strong>Publishing Status:</strong>
            <span class="status-pill {{ $book->publication_status }}">{{ config('rasa_publishing.book_statuses.'.$book->publication_status, ucfirst($book->publication_status)) }}</span>
        </div>
        @if($book->publication_status === 'draft')
            <p class="muted" style="margin:6px 0 0;font-size:13px">
                {{ $hasChapters ? 'Your book has chapters. Click Submit for Review when ready to publish.' : 'Currently a draft. Add at least one chapter, then submit for review.' }}
            </p>
        @elseif($book->publication_status === 'review')
            <p class="muted" style="margin:6px 0 0;font-size:13px">
                @if($missingRequirements === [])
                    Ready for publication. Click Publish Book to make this book live on the public website.
                @else
                    Before publishing: <strong>{{ implode(' · ', $missingRequirements) }}</strong>.
                @endif
            </p>
        @elseif($book->publication_status === 'published')
            <p class="muted" style="margin:6px 0 0;font-size:13px">This book is live on the public website.</p>
        @elseif($book->publication_status === 'archived')
            <p class="muted" style="margin:6px 0 0;font-size:13px">This book is archived and hidden from readers. Submit for Review to restore it.</p>
        @endif
    </div>
    <div class="actions compact-bar-actions">
        @isset($historyCount)
            <a class="button secondary" href="{{ route('admin.books.history', $book) }}">History ({{ $historyCount }})</a>
        @endisset
        @if($book->publication_status === 'published')
            <a class="button secondary" href="{{ url(\App\Models\Book::bookLandingPath($book->slug)) }}" target="_blank" rel="noreferrer">Open live book</a>
            <form method="post" action="{{ route('admin.books.unpublish', $book) }}" style="margin:0">@csrf<button type="submit">Unpublish</button></form>
        @elseif($book->publication_status === 'review' && $hasChapters)
            <form method="post" action="{{ route('admin.books.publish', $book) }}" style="margin:0">@csrf<button type="submit" style="background:#123b70">Publish Book</button></form>
        @elseif(in_array($book->publication_status, ['draft', 'archived'], true))
            <form method="post" action="{{ route('admin.books.submit-review', $book) }}" style="margin:0">@csrf<button type="submit" style="background:#123b70">Submit for Review</button></form>
        @endif
        @isset($addChapterUrl)
            <a class="button" style="background:#123b70" href="{{ $addChapterUrl }}">+ Add Chapter {{ $nextChapterNumber ?? 1 }}</a>
        @endisset
    </div>
</div>
