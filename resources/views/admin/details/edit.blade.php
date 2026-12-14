@extends('portal.layout')

@section('title', 'Book Details | '.$book->title.' | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.workflow', $book) }}"><span aria-hidden="true">←</span> Book Setup</a>
    <div class="create-book-heading" style="margin-bottom:14px">
        <div>
            <h1>Book Details</h1>
            <p>Fields marked <span class="required-mark">*</span> are required; optional bibliographic and profile fields can be left blank.</p>
        </div>
    </div>
    @include('admin.partials.book-publish-bar', ['book' => $book])
    @include('admin.partials.book-metadata-form', ['book' => $book, 'subjects' => $subjects ?? collect()])
</div>
@endsection
