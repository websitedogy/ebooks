@extends('portal.layout')

@section('title', 'My reading | RASA Ebooks')

@section('content')
<h1>My reading</h1>
<p class="muted">Your reading progress and bookmarks are linked to your account.</p>
<section class="card">
    <h2>Continue reading</h2>
    @forelse($progress as $item)
        <article style="padding:14px 0;border-bottom:1px solid #e3e7ed">
            <strong>{{ $item->book->title }}</strong>
            <p class="muted">{{ $item->node?->title ?? 'Not started' }} · {{ $item->progress_percent }}% complete</p>
            <a class="button" href="{{ url('/books/'.$item->book->slug) }}">Open book</a>
        </article>
    @empty
        <p>No reading progress saved yet. Your progress will appear here as you read published books while signed in.</p>
    @endforelse
</section>
<section class="card">
    <h2>Bookmarked sections</h2>
    @forelse($bookmarks as $bookmark)
        <article style="padding:14px 0;border-bottom:1px solid #e3e7ed">
            <strong>{{ $bookmark->node->title }}</strong>
            <p class="muted">{{ $bookmark->book->title }}</p>
            <a href="{{ url('/books/'.$bookmark->book->slug.'/chapters/'.$bookmark->node->slug) }}">Open bookmarked section</a>
        </article>
    @empty
        <p>No bookmarked sections yet.</p>
    @endforelse
</section>
@endsection
