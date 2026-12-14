@extends('portal.layout')

@section('title', 'Preliminary PDF & Book Files | '.$book->title.' | RASA Ebooks')

@section('content')
@php
    $isPublished = $book->publication_status === 'published';
    $primaryCategories = ['complete_pdf', 'complete_epub'];
    $supportingCategories = ['references', 'bibliography', 'glossary', 'index', 'appendix'];
    $allCategories = config('rasa_publishing.book_file_categories');
    $hasSupportingUploads = $book->materials->whereIn('category', $supportingCategories)->whereNotNull('storage_path')->isNotEmpty();
    $latestActiveRevision = ($preliminaryHistory ?? collect())->first(fn ($rev) => in_array($rev->action, ['created', 'updated'], true));
    $firstPageOriginal = (string) ($preliminaryPages->first()?->original_name ?? '');
    $currentPrelimSource = $latestActiveRevision?->node_title
        ?: ($firstPageOriginal !== '' ? preg_replace('/-page-\d+\.png$/i', '.pdf', $firstPageOriginal) : null);
@endphp
<div class="materials-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.workflow', $book) }}"><span aria-hidden="true">←</span> Book Setup</a>
    <div class="create-book-heading" style="margin-bottom:14px">
        <div>
            <h1>Preliminary Pages &amp; Files — {{ $book->title }}</h1>
            <p>Optional step: upload front-matter PDF pages, downloadable book files, or book-level references.</p>
        </div>
    </div>

    @include('admin.partials.book-publish-bar', ['book' => $book])

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please review the errors below:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="post" action="{{ route('admin.books.materials.update', $book) }}" enctype="multipart/form-data">
        @csrf @method('put')

        <section class="materials-card">
            <div class="materials-card-head">
                <div>
                    <h2>1. Preliminary PDF — {{ $book->title }}</h2>
                    <p class="materials-card-sub">Dedicated preliminary pages PDF for this book, rendered before Chapter 1 in the reader.</p>
                </div>
                <span class="badge">{{ $preliminaryPages->isNotEmpty() ? $preliminaryPages->count().' pages ready' : 'Optional' }}</span>
            </div>

            @if($preliminaryPages->isNotEmpty())
                <div class="materials-file-meta">
                    <span><strong>Source file:</strong> {{ $currentPrelimSource ?: 'Uploaded Preliminary PDF' }}</span>
                    @if($preliminaryPages->first()?->updated_at)
                        <span><strong>Last saved:</strong> {{ $preliminaryPages->first()->updated_at->format('M j, Y H:i') }}</span>
                    @endif
                </div>
                <div class="prelim-thumbs-grid">
                    @foreach($preliminaryPages as $page)
                        <div class="prelim-thumb-item">
                            <img src="{{ route('books.preliminary-page', ['slug' => $book->slug, 'material' => $page->id]) }}" alt="{{ $page->title }}">
                            <small>{{ $page->title }}</small>
                        </div>
                    @endforeach
                </div>
                @if(!$isPublished)
                    <label class="inline-option materials-remove-toggle"><input type="checkbox" name="remove_preliminary_pdf" value="1"> Remove current preliminary pages</label>
                @else
                    <p class="materials-card-sub" style="margin:0 0 12px;color:#7a5912">Delete is disabled while this book is Published (Unpublish first to delete pages without replacing).</p>
                @endif
            @endif

            <div class="materials-upload-box">
                <label for="preliminary-pdf">{{ $preliminaryPages->isNotEmpty() ? 'Replace Preliminary PDF for “'.$book->title.'”' : 'Upload Preliminary PDF for “'.$book->title.'”' }}</label>
                <input id="preliminary-pdf" name="preliminary_pdf" type="file" accept=".pdf,application/pdf">
                @error('preliminary_pdf')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>

        <section class="materials-card">
            <div class="materials-card-head">
                <div>
                    <h2>2. Downloadable Book Files</h2>
                    <p class="materials-card-sub">Upload custom or supporting files for readers to download separately (full-book PDF/EPUB is auto-generated from chapters by default).</p>
                </div>
                <span class="badge">{{ $isPublished ? 'Deletes locked' : 'Optional' }}</span>
            </div>
            @if($isPublished)
                <p class="materials-card-sub" style="margin:-6px 0 14px;color:#7a5912">Existing uploaded files cannot be deleted while this book is Published. Unpublish first to remove a file.</p>
            @endif

            <div class="book-files-grid book-files-grid-two">
                @foreach($primaryCategories as $category)
                    @if(isset($allCategories[$category]))
                        <div class="book-file-field">
                            <label for="book-files-{{ $category }}">{{ $allCategories[$category] }}</label>
                            @foreach($book->materials->where('category', $category)->whereNotNull('storage_path') as $material)
                                <p class="uploaded-book-file">
                                    <a href="{{ route('books.materials.download', ['slug' => $book->slug, 'material' => $material->id]) }}">{{ $material->original_name }}</a>
                                    @if(!$isPublished)
                                        <label class="inline-option"><input type="checkbox" name="remove_materials[]" value="{{ $material->id }}"> Remove</label>
                                    @endif
                                </p>
                            @endforeach
                            <input id="book-files-{{ $category }}" name="book_files[{{ $category }}][]" type="file" multiple
                                accept="{{ $category === 'complete_epub' ? '.epub' : '.pdf' }}">
                        </div>
                    @endif
                @endforeach
            </div>

            <details class="optional-fields-group materials-supporting-group" @if($hasSupportingUploads) open @endif>
                <summary>Supporting Downloadable Files (References, Bibliography, Glossary, Index, Appendix — Optional)</summary>
                <div class="book-files-grid book-files-grid-three">
                    @foreach($supportingCategories as $category)
                        @if(isset($allCategories[$category]))
                            <div class="book-file-field">
                                <label for="book-files-{{ $category }}">{{ $allCategories[$category] }}</label>
                                @foreach($book->materials->where('category', $category)->whereNotNull('storage_path') as $material)
                                    <p class="uploaded-book-file">
                                        <a href="{{ route('books.materials.download', ['slug' => $book->slug, 'material' => $material->id]) }}">{{ $material->original_name }}</a>
                                        @if(!$isPublished)
                                            <label class="inline-option"><input type="checkbox" name="remove_materials[]" value="{{ $material->id }}"> Remove</label>
                                        @endif
                                    </p>
                                @endforeach
                                <input id="book-files-{{ $category }}" name="book_files[{{ $category }}][]" type="file" multiple accept=".pdf,.doc,.docx,.txt,.rtf">
                            </div>
                        @endif
                    @endforeach
                </div>
            </details>
        </section>

        <section class="materials-card">
            <div class="materials-card-head">
                <div>
                    <h2>3. Book-level References</h2>
                    <p class="materials-card-sub">Common references for the entire book (displayed in the online reader right after the final chapter).</p>
                </div>
                <span class="badge">Shown after final chapter</span>
            </div>
            <textarea id="book-references" name="book_references_html" data-rich-text-editor data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}">{{ old('book_references_html', $bookReferences) }}</textarea>
        </section>

        <div class="materials-actions-bar">
            <button type="submit" class="button-primary">Save Preliminary Pages &amp; Book Files</button>
            <a class="button secondary" href="{{ route('admin.books.workflow', $book) }}">Back to Book Setup</a>
        </div>
    </form>

    <details class="dash-analytics-panel" aria-label="Preliminary PDF history" style="margin-top:20px">
        <summary>
            <span>Preliminary PDF Upload History ({{ ($preliminaryHistory ?? collect())->count() }})</span>
            <span class="muted" style="font-size:12px;font-weight:600">Click to view history</span>
        </summary>
        <div class="dash-analytics-body">
            <div style="display:flex;justify-content:flex-end;margin-bottom:10px">
                <a class="button secondary" href="{{ route('admin.books.history', $book) }}">Full Book History</a>
            </div>
            @if(($preliminaryHistory ?? collect())->isEmpty())
                <p class="muted" style="margin:0">No Preliminary PDF changes recorded yet.</p>
            @else
                <div class="table-scroll">
                    <table class="prelim-history-table">
                        <thead>
                            <tr><th>Date</th><th>Action</th><th>PDF File</th><th>Pages</th><th>Changed By</th><th>Details</th></tr>
                        </thead>
                        <tbody>
                            @foreach($preliminaryHistory as $revision)
                                @php($snapshot = $revision->after_snapshot ?? $revision->before_snapshot ?? [])
                                @php($actionLabel = match ($revision->action) { 'created' => 'Uploaded', 'updated' => 'Replaced', 'deleted' => 'Removed', default => ucfirst($revision->action) })
                                <tr>
                                    <td>{{ $revision->created_at->format('M j, Y H:i') }}</td>
                                    <td><span class="badge">{{ $actionLabel }}</span></td>
                                    <td>{{ $revision->node_title }}</td>
                                    <td>{{ $snapshot['page_count'] ?? '—' }}</td>
                                    <td>{{ $revision->user?->name ?? 'System' }}</td>
                                    <td>
                                        <details>
                                            <summary>View snapshot</summary>
                                            @if($revision->before_snapshot)
                                                <small class="muted"><strong>Previous:</strong> {{ $revision->before_snapshot['source_name'] ?? '—' }} ({{ $revision->before_snapshot['page_count'] ?? 0 }} pages)</small><br>
                                            @endif
                                            @if($revision->after_snapshot)
                                                <small class="muted"><strong>Current:</strong> {{ $revision->after_snapshot['source_name'] ?? '—' }} ({{ $revision->after_snapshot['page_count'] ?? 0 }} pages)</small>
                                            @endif
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </details>
</div>
@endsection
