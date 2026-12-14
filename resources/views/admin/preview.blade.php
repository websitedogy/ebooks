@extends('portal.layout')

@section('title', 'Reader preview: '.$book->title)

@section('content')
<style>
    .book-preview-node { margin: 22px 0; }
    .book-preview-node > h2,
    .book-preview-node > h3,
    .book-preview-node > h4,
    .book-preview-node > h5,
    .book-preview-node > h6 { color: #0c2d5a; font-family: Georgia, serif; line-height: 1.3; }
    .book-preview-node--level-1 > h2 { margin-left: 0; font-size: 30px; font-weight: 700; }
    .book-preview-node--level-2 > h3 { margin-left: 24px; font-size: 23px; font-weight: 600; }
    .book-preview-node--level-3 > h4 { margin-left: 48px; font-size: 20px; font-weight: 600; }
    .book-preview-node--level-4 > h5 { margin-left: 72px; font-size: 17px; font-weight: 500; }
    .book-preview-node--level-5 > h6 { margin-left: 96px; font-size: 16px; font-weight: 500; }
</style>
<a href="{{ route('admin.books.edit', $book) }}">← Back to editing</a>
<article class="card">
    <p class="badge">Private preview — not published</p>
    <h1>{{ $book->title }}</h1>
    <p class="muted">{{ $book->author }} · {{ $book->published_year }}</p>
    @foreach($nodes as $node)
        @include('admin.partials.preview-node', ['node' => $node, 'nodeIndexMap' => $nodeIndexMap])
    @endforeach
</article>
@endsection
