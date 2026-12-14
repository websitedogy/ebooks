@extends('portal.layout')

@section('title', 'Book setup | '.$book->title.' | RASA Ebooks')

@section('content')
@php($hasContributors = $book->book_type === 'edited' ? $book->editors()->exists() : $book->authors()->exists())
@php($detailsDone = filled($book->title) && filled($book->category) && $hasContributors && ($book->book_type === 'edited' || filled($book->doi)))
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.index') }}"><span aria-hidden="true">←</span> Publishing Dashboard</a>
    <div class="admin-dashboard-header" style="margin-bottom:14px">
        <div>
            <h1>{{ $book->title }}</h1>
            <p class="muted" style="margin:0">{{ config('rasa_publishing.book_types.'.$book->book_type, ucfirst($book->book_type)) }} · {{ $book->category }} · {{ $book->published_year }} — Follow steps 1 to 3 below to publish.</p>
        </div>
        <a class="button secondary" href="{{ route('admin.books.history', $book) }}">Revision History</a>
    </div>

    @include('admin.partials.book-publish-bar', ['book' => $book])

    <section class="card setup-steps-card" aria-label="Book setup steps">
        <div class="setup-step-row">
            <div class="setup-step-info">
                <span class="book-workflow-step-label">STEP 1 · BOOK METADATA</span>
                <strong>Book Details <span class="setup-step-badge {{ $detailsDone ? 'done' : 'pending' }}">{{ $detailsDone ? 'Completed' : 'Needs Review' }}</span></strong>
                <span class="muted">
                    {{ str_replace(["\r\n", "\n"], '; ', $book->author ?: 'No contributors added yet') }}
                    @if($book->doi) · DOI: {{ $book->doi }}@elseif($book->book_type === 'authored') · Add a Book DOI before publishing @endif
                </span>
            </div>
            <a class="button secondary" href="{{ route('admin.books.details.edit', $book) }}">Edit Details</a>
        </div>
        <div class="setup-step-row">
            <div class="setup-step-info">
                <span class="book-workflow-step-label">STEP 2 · CONTENT (REQUIRED)</span>
                <strong>Chapters &amp; Content <span class="setup-step-badge {{ $chapterCount > 0 ? 'done' : 'pending' }}">{{ $chapterCount > 0 ? 'Completed' : 'Required' }}</span></strong>
                <span class="muted">{{ $chapterCount }} {{ $chapterCount === 1 ? 'chapter' : 'chapters' }} · {{ $sectionCount }} total {{ $sectionCount === 1 ? 'section' : 'sections' }}</span>
            </div>
            <a class="button" style="background:#123b70" href="{{ $chapterCount ? route('admin.books.edit', $book) : route('admin.nodes.create', $book) }}">{{ $chapterCount ? 'Manage Chapters' : '+ Add Chapter 1' }}</a>
        </div>
        <div class="setup-step-row">
            <div class="setup-step-info">
                <span class="book-workflow-step-label">STEP 3 · OPTIONAL DOWNLOADS</span>
                <strong>Preliminary Pages &amp; Book Files <span class="setup-step-badge optional">{{ ($preliminaryPageCount + $bookFileCount) > 0 ? 'Uploaded' : 'Optional' }}</span></strong>
                <span class="muted">{{ $preliminaryPageCount }} preliminary {{ $preliminaryPageCount === 1 ? 'page' : 'pages' }} · {{ $bookFileCount }} downloadable {{ $bookFileCount === 1 ? 'file' : 'files' }}</span>
            </div>
            <a class="button secondary" href="{{ route('admin.books.materials.edit', $book) }}">Manage Files</a>
        </div>
    </section>
</div>
@endsection
