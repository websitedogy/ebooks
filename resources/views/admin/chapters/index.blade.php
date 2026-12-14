@extends('portal.layout')

@section('title', 'Add Chapters | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.index') }}"><span aria-hidden="true">←</span> Publishing Dashboard</a>
    <div class="create-book-heading">
        <span class="create-book-heading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
        </span>
        <div>
            <h1>Add Chapters</h1>
            <p>Select a book to add chapters, titles, subtitles, and the text for each section.</p>
        </div>
    </div>

    @if($selectedBook)
        <section class="card" style="border-color:#a9c5fa;background:#f7faff">
            <strong>Continue with this book</strong>
            <p style="margin:8px 0 14px">{{ $selectedBook->title }} · {{ $selectedBook->nodes_count }} content sections</p>
            <a class="button" href="{{ $selectedBook->nodes_count ? route('admin.books.edit', $selectedBook) : route('admin.nodes.create', $selectedBook) }}">
                {{ $selectedBook->nodes_count ? 'Manage chapters' : '+ Add Chapter 1' }}
            </a>
        </section>
    @endif

    <section class="card">
        <h2>Select a book</h2>
        <div class="table-scroll">
            <table>
                <thead>
                    <tr><th>Book</th><th>Status</th><th>Chapters / sections</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse($books as $book)
                        <tr @if($selectedBook?->is($book)) style="background:#f4f8ff" @endif>
                            <td><strong>{{ $book->title }}</strong><br><span class="muted">{{ str_replace("\n", ', ', $book->author ?: 'No contributors') }}</span></td>
                            <td><span class="status-pill {{ $book->publication_status }}">{{ str_replace('_', ' ', ucfirst($book->publication_status)) }}</span></td>
                            <td>{{ $book->nodes_count }} {{ \Illuminate\Support\Str::plural('section', $book->nodes_count) }}</td>
                            <td style="text-align:right">
                                <a class="button" style="padding:7px 12px;font-size:12px;background:#123b70" href="{{ $book->nodes_count ? route('admin.books.edit', $book) : route('admin.nodes.create', $book) }}">{{ $book->nodes_count ? 'Manage chapters' : '+ Add Chapter 1' }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No books found. Create a book before adding chapters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($books->hasPages())
            <div class="admin-pagination-bar">
                <span class="muted">Showing {{ $books->firstItem() }}–{{ $books->lastItem() }} of {{ $books->total() }}</span>
                {{ $books->links('pagination::default') }}
            </div>
        @endif
    </section>
</div>
@endsection
