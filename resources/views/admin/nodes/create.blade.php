@extends('portal.layout')

@section('title', 'Add Content | '.$book->title.' | RASA Ebooks')

@section('content')
@php($selectedParentId = old('parent_id', $parentNode?->id ?? request()->query('parent_id')))
@php($isRootHeading = empty($selectedParentId))
@php($nextChapterNumber = $nodes->count() + 1)
@php($parentIndex = $parentNode ? ($nodeIndexMap[$parentNode->id] ?? '') : '')
@php($nextNumber = match (true) {
    ! $parentNode => (string) $nextChapterNumber,
    default => ($parentIndex !== '' ? $parentIndex.'.' : '').($parentNode->children()->count() + 1),
})
@php($itemKind = match (true) {
    ! $parentNode => 'Chapter',
    $parentNode->depth === 1 => 'Topic',
    default => 'Sub-topic',
})
@php($trailText = ! empty($parentTrail) ? implode(' › ', $parentTrail) : 'Top level of this book')
@php($contextLabel = match (true) {
    ! $parentNode => 'Chapter '.$nextNumber.' (Top level of this book)',
    $parentNode->depth === 1 => 'Topic '.$nextNumber.' inside Chapter '.$parentIndex.': '.$parentNode->title,
    default => 'Sub-topic '.$nextNumber.' inside '.$parentIndex.'. '.$parentNode->title,
})
@php($hasOptionalChapterErrors = $errors->hasAny(['subtitle', 'citation_publication_date', 'page_start', 'page_end', 'abstract', 'keywords', 'chapter_document']))
@php($defaultChapterDoi = $book->book_type === 'edited' ? $book->defaultChapterDoi((int) $nextChapterNumber) : '')
@php($autoNodeLandingCode = \App\Models\Book::nodeSlugForIndex((string) $book->slug, (string) $nextNumber))
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.edit', $book) }}"><span aria-hidden="true">←</span> Back to Book Outline</a>
    <div class="admin-dashboard-header" style="margin-bottom:12px">
        <div>
            <h1 id="chapter-editor-heading" style="margin:0 0 4px">Add {{ $itemKind }} {{ $nextNumber }}</h1>
            <p class="muted" id="chapter-editor-subtitle" style="margin:0">{{ $book->title }} · {{ $trailText }}</p>
        </div>
        <a class="button secondary" href="{{ route('admin.books.history', $book) }}">History ({{ $historyCount }})</a>
    </div>

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please correct the following:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card" id="chapter-editor" data-book-type="{{ $book->book_type }}" style="padding:24px 26px">
        <form id="chapter-add-form" method="post" action="{{ route('admin.nodes.store', $book) }}" enctype="multipart/form-data">
            @csrf
            <div class="create-book-fields" style="grid-template-columns:minmax(0,1.4fr) minmax(0,1.6fr);margin-bottom:16px">
                <div>
                    <label id="new-title-label" for="new-title" style="margin-top:0">{{ $itemKind }} Title <span class="required-mark">*</span> <small class="field-optional">(Will be added as {{ $itemKind }} {{ $nextNumber }})</small></label>
                    <input class="wp-title-input" id="new-title" name="title" value="{{ old('title') }}" required maxlength="255" placeholder="{{ $isRootHeading ? 'e.g. Introduction to Geology' : 'e.g. Scope and Methods' }}" style="width:100%">
                    @error('title')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label id="parent-section-label" for="parent_id" style="margin-top:0">Add Under <small class="field-optional">(Where this item should go)</small></label>
                    <select id="parent_id" name="parent_id" data-next-chapter="{{ $nextChapterNumber }}">
                        @if($scopedParentChain->isNotEmpty())
                            @foreach($scopedParentChain as $chainNode)
                                @php($chainIdx = $nodeIndexMap[$chainNode->id] ?? '')
                                @php($chainNext = ($chainIdx !== '' ? $chainIdx.'.' : '').($chainNode->children_count + 1))
                                @php($chainKind = $chainNode->depth === 1 ? 'Topic' : 'Sub-topic')
                                @php($chainHeading = $chainNode->depth === 1
                                    ? 'Chapter '.$chainIdx.': '.$chainNode->title
                                    : ($chainIdx !== '' ? $chainIdx.'. ' : '').$chainNode->title)
                                <option value="{{ $chainNode->id }}" data-depth="{{ $chainNode->depth }}" data-trail="{{ $chainHeading }}" data-next="{{ $chainKind }} {{ $chainNext }}" @selected((string) $selectedParentId === (string) $chainNode->id)>{{ $chainHeading }} → adds {{ $chainKind }} {{ $chainNext }}</option>
                            @endforeach
                            <option value="" data-depth="0" data-next="Chapter {{ $nextChapterNumber }}" @selected(empty($selectedParentId))>New Chapter (adds Chapter {{ $nextChapterNumber }})</option>
                        @else
                            <option value="" data-depth="0" data-next="Chapter {{ $nextChapterNumber }}" @selected(empty($selectedParentId))>New Chapter (adds Chapter {{ $nextChapterNumber }})</option>
                            @foreach($nodes as $chapter)
                                @include('admin.partials.parent-option', [
                                    'node' => $chapter,
                                    'nodeIndexMap' => $nodeIndexMap,
                                    'trailPrefix' => '',
                                ])
                            @endforeach
                        @endif
                    </select>
                    <div class="creation-preview-pill" id="creation-preview-pill">Adding: {{ $contextLabel }}</div>
                    <p id="new-level-help" class="muted" style="margin:5px 0 0;font-size:12px">Leave content blank for a heading-only entry, or write body text below. Saving returns to Book Outline.</p>
                </div>
            </div>

            <div style="margin-bottom:16px">
                <label id="new-content-label" for="new-content" style="margin-top:0">{{ $itemKind }} Content <small class="field-optional">(Body content below this heading — optional)</small></label>
                @error('content_html')<p class="error">{{ $message }}</p>@enderror
                <textarea id="new-content" name="content_html" rows="14" data-rich-text-editor data-outline-content data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}" placeholder="Write the text here.">{{ old('content_html') }}</textarea>
            </div>

            <div data-chapter-only-fields @if(!$isRootHeading) hidden @endif style="margin-bottom:16px">
                <label for="chapter-references">Chapter References <span class="field-optional">(Optional)</span></label>
                <p class="muted" style="margin:0 0 8px;font-size:12px">Citations and DOI links shown after the chapter content.</p>
                @error('references_html')<p class="error">{{ $message }}</p>@enderror
                <textarea id="chapter-references" name="references_html" data-rich-text-editor data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}">{{ old('references_html') }}</textarea>
            </div>

            @if($book->book_type === 'edited')
                <div class="admin-form-section" data-chapter-only-fields @if(!$isRootHeading) hidden @endif>
                    <h3>Chapter Authors &amp; DOI <span class="required-mark">*</span></h3>
                    <p class="muted">Required before publishing an edited volume.</p>
                    <div style="max-width:420px;margin-bottom:14px">
                        <label for="new-doi">Chapter DOI <span class="required-mark">*</span></label>
                        <input id="new-doi" name="citation_doi" value="{{ old('citation_doi', $defaultChapterDoi) }}" placeholder="{{ $defaultChapterDoi ?: $doiPrefix.'/rasabooks.'.($book->published_year ?? date('Y')).'.'.$book->slug.'.c01' }}">
                        @error('citation_doi')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <fieldset class="contributor-group" data-chapter-authors @if(!$isRootHeading) hidden disabled @endif>
                        <legend>Chapter Authors <span class="required-mark">*</span></legend>
                        @include('admin.partials.contributor-fields', [
                            'fieldPrefix' => 'chapter_authors',
                            'contributors' => old('chapter_authors', [['full_name' => '', 'contributor_order' => 1]]),
                            'addLabel' => '+ Add Chapter Author',
                        ])
                    </fieldset>
                    @error('chapter_authors')<p class="error">{{ $message }}</p>@enderror
                </div>
            @endif

            <details class="optional-fields-group" @if($hasOptionalChapterErrors) open @endif>
                <summary>Optional Details (Subtitle, Pages, Publication Date, Abstract, Tags, Upload DOC/DOCX)</summary>
                <div style="margin-top:14px;display:grid;gap:14px">
                    <div class="row">
                        <div>
                            <label for="new-subtitle" style="margin-top:0">Subtitle <span class="field-optional">(Optional)</span></label>
                            <input id="new-subtitle" name="subtitle" value="{{ old('subtitle') }}" maxlength="255" placeholder="Optional subtitle">
                        </div>
                        <div>
                            <label style="margin-top:0">Auto Chapter URL <span class="field-optional">(From Book Code {{ $book->slug }})</span></label>
                            <input id="auto-node-url-preview" value="/chapter-view.php?{{ $autoNodeLandingCode }}" readonly tabindex="-1" style="background:#f8fafc;color:#475569">
                        </div>
                    </div>

                    <div data-chapter-only-fields @if(!$isRootHeading) hidden @endif>
                        <div class="create-book-fields">
                            <div><label for="new-date">Publication Date</label><input id="new-date" name="citation_publication_date" value="{{ old('citation_publication_date') }}" placeholder="YYYY or YYYY-MM-DD"></div>
                            <div><label for="page-start">Page Start</label><input id="page-start" name="page_start" type="number" min="1" value="{{ old('page_start') }}"></div>
                            <div><label for="page-end">Page End</label><input id="page-end" name="page_end" type="number" min="1" value="{{ old('page_end') }}"></div>
                        </div>
                        @if($book->book_type !== 'edited')
                            <p class="muted" style="margin:8px 0 0;font-size:12px">Chapter authors and DOI inherit from the authored book.</p>
                        @endif

                        <div style="margin-top:12px">
                            <label for="chapter-abstract">Abstract <span class="field-optional">(Optional)</span></label>
                            <textarea id="chapter-abstract" name="abstract" rows="8" data-rich-text-editor data-image-upload-url="{{ route('admin.books.editor-images.store', $book) }}" placeholder="Short summary">{{ old('abstract') }}</textarea>
                        </div>

                        <div style="margin-top:12px">
                            <label for="chapter-tags">Tags / Keywords <span class="field-optional">(Optional)</span></label>
                            @include('admin.partials.tags-input', [
                                'name' => 'keywords',
                                'inputId' => 'chapter-tags',
                                'value' => old('keywords'),
                                'placeholder' => 'Type keyword and press Enter',
                            ])
                        </div>
                    </div>

                    <div class="wp-file-box">
                        <label for="new-document" style="margin-top:0">Upload DOC or DOCX (Optional, up to 25 MB)</label>
                        <input id="new-document" name="chapter_document" type="file" accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                        <p class="muted" style="margin:6px 0 0;font-size:12px">Attach a Word source file if available.</p>
                    </div>
                </div>
            </details>

            <div class="actions create-book-actions" style="border-top:1px solid #edf2f9;padding-top:16px">
                <button class="button-primary" id="add-content-button" type="submit">+ Save {{ $itemKind }} {{ $nextNumber }}</button>
                <a class="button button-secondary" href="{{ route('admin.books.edit', $book) }}">Cancel</a>
            </div>
        </form>
    </section>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var parentSelect = document.getElementById('parent_id');
        var chapterOnlyWraps = document.querySelectorAll('[data-chapter-only-fields]');
        var submit = document.getElementById('add-content-button');
        var titleLabel = document.getElementById('new-title-label');
        var titleInput = document.getElementById('new-title');
        var editorHeading = document.getElementById('chapter-editor-heading');
        var editorSubtitle = document.getElementById('chapter-editor-subtitle');
        var previewPill = document.getElementById('creation-preview-pill');
        var contentLabel = document.getElementById('new-content-label');
        if (!parentSelect || !submit || !titleLabel) return;

        var bookTitlePrefix = editorSubtitle ? (editorSubtitle.textContent.split(' · ')[0] || '') : '';

        function setLabelText(el, mainText, reqMark, hintText) {
            el.textContent = '';
            el.appendChild(document.createTextNode(mainText + ' '));
            if (reqMark) {
                var span = document.createElement('span');
                span.className = 'required-mark';
                span.textContent = '*';
                el.appendChild(span);
                el.appendChild(document.createTextNode(' '));
            }
            var small = document.createElement('small');
            small.className = 'field-optional';
            small.textContent = hintText;
            el.appendChild(small);
        }

        function updateParentChoices() {
            var selectedOption = parentSelect.selectedOptions[0];
            var parentDepth = selectedOption ? Number(selectedOption.getAttribute('data-depth') || '0') : 0;
            var isChapter = parentDepth === 0;
            var nextChapter = parentSelect.getAttribute('data-next-chapter') || '1';
            var nextLabel = (selectedOption && selectedOption.getAttribute('data-next')) || ('Chapter ' + nextChapter);
            var trail = (selectedOption && selectedOption.getAttribute('data-trail')) || 'Top level of this book';
            var kind = isChapter ? 'Chapter' : (parentDepth === 1 ? 'Topic' : 'Sub-topic');

            chapterOnlyWraps.forEach(function (wrap) {
                wrap.hidden = !isChapter;
                wrap.querySelectorAll('input, textarea, select, fieldset').forEach(function (field) {
                    field.disabled = !isChapter;
                });
            });

            if (editorHeading) editorHeading.textContent = 'Add ' + nextLabel;
            if (editorSubtitle && bookTitlePrefix) editorSubtitle.textContent = bookTitlePrefix + ' · ' + trail;
            setLabelText(titleLabel, kind + ' Title', true, '(Will be added as ' + nextLabel + ')');
            if (contentLabel) setLabelText(contentLabel, kind + ' Content', false, '(Body content below this heading — optional)');
            if (titleInput) {
                titleInput.placeholder = isChapter
                    ? 'e.g. Introduction to Geology'
                    : (parentDepth === 1 ? 'e.g. Scope of Geology' : 'e.g. Field Methods');
            }
            if (previewPill) previewPill.textContent = isChapter
                ? 'Adding: ' + nextLabel + ' (top-level chapter)'
                : 'Adding: ' + nextLabel + ' inside ' + trail;
            submit.textContent = '+ Save ' + nextLabel;
        }

        parentSelect.addEventListener('change', updateParentChoices);
        updateParentChoices();
    });
</script>
@endsection
