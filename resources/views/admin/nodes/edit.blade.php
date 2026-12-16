@extends('portal.layout')

@section('title', 'Edit '.$node->title.' | RASA Ebooks')

@section('content')
@php($levelLabel = match (true) {
    $node->depth === 1 => 'Chapter',
    $node->depth === 2 => 'Section (H2)',
    $node->depth === 3 => 'Sub-section (H3)',
    default => 'Section (H'.$node->depth.')',
})
@php($headingLabel = 'H'.$node->depth)
@php($documentMedia = $node->media->first(fn ($media) => in_array($media->mime_type, \App\Models\BookMedia::WORD_DOCUMENT_MIME_TYPES, true)))
@php($chapterAuthors = old('chapter_authors', $node->authors->toArray()))
@php($hasOptionalNodeErrors = $errors->hasAny(['subtitle', 'slug', 'citation_publication_date', 'page_start', 'page_end', 'abstract', 'keywords', 'chapter_pdf', 'chapter_document']))
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.edit', $book) }}"><span aria-hidden="true">←</span> Back to Book Outline</a>
    <div class="create-book-heading" style="margin-bottom:14px">
        <div>
            <h1>Edit {{ $levelLabel }}</h1>
            <p>{{ $book->title }}@if($node->parent) · Inside “{{ $node->parent->title }}”@endif</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card create-book-card node-edit-card">
        <form method="post" action="{{ route('admin.nodes.update', $node) }}" enctype="multipart/form-data">
            @csrf @method('put')
            <div class="create-book-fields" style="grid-template-columns:minmax(0,2fr) 150px;margin-bottom:14px">
                <div>
                    <label for="node-title">{{ $node->depth === 1 ? 'Chapter Title' : 'Section Title' }} <small class="field-optional">({{ $headingLabel }})</small></label>
                    <input class="wp-title-input" id="node-title" name="title" value="{{ old('title', $node->title) }}" required maxlength="255" style="width:100%">
                </div>
                <div>
                    <label for="node-order">Order</label>
                    <input id="node-order" name="sort_order" type="number" min="0" max="65535" value="{{ old('sort_order', $node->sort_order) }}" required>
                </div>
            </div>

            <div style="margin-bottom:16px">
                <label for="node-content">Content <small class="field-optional">(Body content below this heading — optional)</small></label>
                <textarea id="node-content" name="content_html" data-rich-text-editor data-outline-content data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}">{{ old('content_html', $node->content_html) }}</textarea>
            </div>

            @if($node->depth === 1)
                <div style="margin-bottom:16px">
                    <label for="node-references">Chapter References <span class="field-optional">(Optional)</span></label>
                    <p class="muted" style="margin:0 0 8px;font-size:12px">Citations and DOI links shown after the chapter content.</p>
                    <textarea id="node-references" name="references_html" data-rich-text-editor data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}">{{ old('references_html', $node->references_html) }}</textarea>
                </div>

                @if($book->book_type === 'edited')
                    <section class="admin-form-section">
                        <h3>Chapter Authors &amp; DOI <span class="required-mark">*</span></h3>
                        <div style="max-width:420px;margin-bottom:14px">
                            <label for="node-doi">Chapter DOI <span class="required-mark">*</span></label>
                            <input id="node-doi" name="citation_doi" value="{{ old('citation_doi', $node->citation_doi ?: $book->defaultChapterDoi($node->chapter_number ?? 1)) }}" placeholder="{{ $book->defaultChapterDoi($node->chapter_number ?? 1) }}">
                        </div>
                        <fieldset class="contributor-group">
                            <legend>Chapter Authors <span class="required-mark">*</span></legend>
                            @include('admin.partials.contributor-fields', [
                                'fieldPrefix' => 'chapter_authors',
                                'contributors' => $chapterAuthors ?: [['full_name' => '', 'contributor_order' => 1]],
                                'addLabel' => '+ Add Chapter Author',
                            ])
                        </fieldset>
                    </section>
                @else
                    <p class="muted" style="margin:0 0 12px;font-size:13px">Chapter authors and DOI inherit from this authored book.</p>
                @endif
            @endif

            <details class="optional-fields-group" @if($hasOptionalNodeErrors || $pdfMedia || $documentMedia || $node->citation_pdf_url || filled($node->abstract)) open @endif>
                <summary>Optional Settings &amp; Files (Subtitle, Pages, Date, Abstract, Tags, PDF / Word Upload)</summary>
                <div style="margin-top:14px;display:grid;gap:14px">
                    <div class="row">
                        <div>
                            <label for="node-subtitle" style="margin-top:0">Subtitle <span class="field-optional">(Optional)</span></label>
                            <input id="node-subtitle" name="subtitle" value="{{ old('subtitle', $node->subtitle) }}" maxlength="255">
                        </div>
                        <div>
                            <label style="margin-top:0">Auto Landing URL</label>
                            <input value="/chapter-view.php?{{ $node->slug }}" readonly tabindex="-1" style="background:#f8fafc;color:#475569">
                        </div>
                    </div>

                    @if($node->depth === 1)
                        <div class="create-book-fields">
                            <div>
                                <label for="node-date">Publication Date</label>
                                <input id="node-date" name="citation_publication_date" value="{{ old('citation_publication_date', $node->citation_publication_date) }}" placeholder="YYYY or YYYY-MM-DD">
                            </div>
                            <div>
                                <label for="page-start">Page Start</label>
                                <input id="page-start" name="page_start" type="number" min="1" value="{{ old('page_start', $node->page_start) }}">
                            </div>
                            <div>
                                <label for="page-end">Page End</label>
                                <input id="page-end" name="page_end" type="number" min="1" value="{{ old('page_end', $node->page_end) }}">
                            </div>
                        </div>

                        <div>
                            <label for="chapter-abstract">Abstract <span class="field-optional">(Optional)</span></label>
                            <textarea id="chapter-abstract" name="abstract" rows="8" data-rich-text-editor data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}">{{ old('abstract', $node->abstract) }}</textarea>
                        </div>

                        <div>
                            <label for="chapter-tags">Tags <span class="field-optional">(Optional)</span></label>
                            @include('admin.partials.tags-input', [
                                'name' => 'keywords',
                                'inputId' => 'chapter-tags',
                                'value' => old('keywords', $node->keywords ?? []),
                                'placeholder' => 'e.g. distributed systems, consensus',
                            ])
                        </div>

                        <div class="book-file-field">
                            @if($pdfMedia)
                                <p class="muted" style="margin:0 0 6px">Current chapter PDF: <a href="{{ route('books.media', ['slug' => $book->slug, 'media' => $pdfMedia->id]) }}">{{ $pdfMedia->original_name }}</a></p>
                            @elseif($node->citation_pdf_url)
                                <p class="muted" style="margin:0 0 6px">Current chapter PDF: <a href="{{ $node->citation_pdf_url }}">Download PDF</a></p>
                            @endif
                            <label for="node-pdf" style="margin-top:0">Upload or replace chapter PDF</label>
                            <input id="node-pdf" name="chapter_pdf" type="file" accept=".pdf,application/pdf">
                            <input type="hidden" name="citation_pdf_url" value="{{ old('citation_pdf_url', $node->citation_pdf_url) }}">
                        </div>
                    @endif

                    <div class="book-file-field">
                        @if($documentMedia)
                            <p class="muted" style="margin:0 0 6px">Current document: <a href="{{ route('books.media', ['slug' => $book->slug, 'media' => $documentMedia->id]) }}">{{ $documentMedia->original_name }}</a></p>
                        @endif
                        <label for="node-document" style="margin-top:0">Upload or replace DOC or DOCX (up to 25 MB)</label>
                        <input id="node-document" name="chapter_document" type="file" accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                    </div>
                </div>
            </details>

            <div class="actions create-book-actions">
                <button class="button-primary" type="submit">Save changes</button>
                <a class="button button-secondary" href="{{ route('admin.books.edit', $book) }}">Cancel</a>
            </div>
        </form>

        <form method="post" action="{{ route('admin.nodes.delete', $node) }}" onsubmit="return confirm('Delete this section and all nested sections?')" style="margin-top:14px;padding-top:14px;border-top:1px solid #edf2f9">
            @csrf @method('delete')
            <button class="button secondary" type="submit" style="color:#8e1c1c">Delete {{ strtolower($levelLabel) }}</button>
        </form>
    </section>
</div>
@endsection
