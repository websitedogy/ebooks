@extends('portal.layout')

@section('title', 'Book Outline | '.$book->title.' | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.workflow', $book) }}"><span aria-hidden="true">←</span> Book Setup</a>
    <div class="admin-dashboard-header" style="margin-bottom:8px">
        <div>
            <h1 style="margin:0 0 4px">{{ $book->title }}</h1>
            <p class="muted" style="margin:0">{{ config('rasa_publishing.book_types.'.$book->book_type, ucfirst($book->book_type)) }} · {{ $chapterOptions->count() }} {{ \Illuminate\Support\Str::plural('chapter', $chapterOptions->count()) }} · {{ $sectionCount }} total {{ \Illuminate\Support\Str::plural('item', $sectionCount) }}</p>
        </div>
    </div>

    @include('admin.partials.book-publish-bar', [
        'book' => $book,
        'historyCount' => $historyCount,
        'addChapterUrl' => route('admin.nodes.create', $book),
        'nextChapterNumber' => $chapterOptions->count() + 1,
    ])

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($book->publication_status !== 'archived')
        <form id="book-action-archive" method="post" action="{{ route('admin.books.archive', $book) }}" hidden>@csrf</form>
    @endif

    <section id="chapter-editor" class="card outline-card" aria-label="Book table of contents">
        <div class="outline-card-head">
            <div>
                <h2>Book Outline ({{ $sectionCount }})</h2>
            </div>
            <form class="outline-filter" method="get" action="{{ route('admin.books.edit', $book) }}#chapter-editor">
                <label for="outline-chapter-filter">Filter by chapter</label>
                <select id="outline-chapter-filter" name="chapter">
                    <option value="">All chapters</option>
                    @foreach($chapterOptions as $chapterOption)
                        <option value="{{ $chapterOption->id }}" {{ (string) $selectedChapterId === (string) $chapterOption->id ? 'selected' : '' }}>
                            Chapter {{ $nodeIndexMap[$chapterOption->id] ?? '' }}: {{ $chapterOption->title }}
                        </option>
                    @endforeach
                </select>
                <button class="button secondary" type="submit">Apply</button>
                @if($selectedChapterId)
                    <a class="button secondary" href="{{ route('admin.books.edit', $book) }}#chapter-editor">Show all</a>
                @endif
            </form>
        </div>
        @if($nodes->isEmpty())
            <div style="padding:24px;border:1.5px dashed #bfd3f2;border-radius:12px;background:#f8fbff;text-align:center">
                <p style="margin:0 0 12px;font-weight:700;color:#10294f">No chapters added yet</p>
                <p class="muted" style="margin:0 0 16px;font-size:13px">Create Chapter 1 first, then add Topics (1, 1.1, 2, 2.1) inside it.</p>
                <a class="button" style="background:#123b70" href="{{ route('admin.nodes.create', $book) }}">+ Add Chapter 1</a>
            </div>
        @else
            <div class="table-scroll">
                <table class="chapter-content-table">
                    <thead><tr><th>Type</th><th>Title</th><th>Preview</th><th>DOI</th><th>Actions</th></tr></thead>
                    <tbody>
                        @foreach($nodes as $chapter)
                            @include('admin.partials.node', ['node' => $chapter, 'nodeIndexMap' => $nodeIndexMap])
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="actions" style="justify-content:space-between;margin-top:16px">
        <a class="button secondary" href="{{ route('admin.books.history', $book) }}">History ({{ $historyCount }})</a>
        @if($book->publication_status !== 'archived')
            <button class="button secondary" type="submit" form="book-action-archive">Archive Book</button>
        @endif
    </div>
</div>
@endsection
