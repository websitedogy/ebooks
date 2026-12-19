@extends('portal.layout')

@section('title', 'Create a book | RASA Ebooks')

@section('content')
@php($selectedBookType = old('book_type', 'authored'))
@php($contributorDefaults = [['full_name' => '', 'contributor_order' => 1]])
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.index') }}"><span aria-hidden="true">←</span> Publishing Dashboard</a>
    <div class="create-book-heading" style="margin-bottom:14px">
        <span class="create-book-heading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none"><path d="M6 3.5h8l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3.5v5h5M8 13h8m-8 4h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </span>
        <div>
            <h1>Create a Book</h1>
            <p>Fill in the book details below, then click <strong>Save Details and Continue</strong> to start adding chapters.</p>
        </div>
    </div>

    <div class="wizard-stepper" aria-label="Publishing steps">
        <span class="wizard-step is-current"><span class="wizard-step-num">1</span> Book Details</span>
        <span class="wizard-arrow" aria-hidden="true">→</span>
        <span class="wizard-step"><span class="wizard-step-num">2</span> Add Chapters</span>
        <span class="wizard-arrow" aria-hidden="true">→</span>
        <span class="wizard-step"><span class="wizard-step-num">3</span> Files &amp; Publish</span>
    </div>

    <section class="card create-book-card">
        @if($errors->any())
            <div class="alert error" role="alert">
                <strong>Please correct the following:</strong>
                <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="post" action="{{ route('admin.books.store') }}" enctype="multipart/form-data">
            @csrf
            @php($doiPrefix = \App\Models\PublisherSetting::current()->doi_prefix)
            @php($suggestedBookCode = \App\Models\Book::nextBookCode())
            @php($initialBookCode = old('slug', $suggestedBookCode))
            @php($suggestedBookDoi = \App\Models\Book::defaultDoiForCode((string) $initialBookCode, old('published_year', date('Y')), $doiPrefix))
            @php($initialBookDoi = old('doi', strlen($suggestedBookDoi) <= 255 ? $suggestedBookDoi : ''))
            @php($subtitleColor = old('subtitle_color', ''))
            @php($hasAdvancedBookErrors = $errors->hasAny(['publication_date', 'ebook_isbn', 'edition_number', 'volume_number', 'issue_number', 'series_name', 'series_issn', 'print_isbn', 'publication_language', 'publication_status']))

            <section class="admin-form-section" aria-labelledby="create-book-basics-heading">
                <h3 id="create-book-basics-heading">1. Essential Book Info</h3>
                <p class="muted">Enter the main details below to create your book. You can add chapters right after saving.</p>
                <div class="create-book-fields">
                    <div class="book-title-subtitle-fields">
                        <div>
                            <label for="title">Book Title <span class="required-mark">*</span></label>
                            <input id="title" name="title" value="{{ old('title') }}" placeholder="e.g. Introduction to Environmental Hydrology" required maxlength="255">
                            @error('title')<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div class="book-subtitle-field">
                            <label for="subtitle">Subtitle <span class="field-optional">(Optional)</span></label>
                            <div class="book-subtitle-control" data-subtitle-color-control>
                                <input class="book-subtitle-text" id="subtitle" name="subtitle" value="{{ old('subtitle') }}" maxlength="255">
                                <div class="book-subtitle-color-picker">
                                    <input type="color" data-subtitle-color-picker data-default-color="#647184" value="{{ $subtitleColor ?: '#647184' }}" aria-label="Subtitle text color">
                                    <input type="hidden" name="subtitle_color" value="{{ $subtitleColor }}" data-subtitle-color-value>
                                    <button class="book-subtitle-color-default" type="button" data-subtitle-color-reset>Default</button>
                                </div>
                            </div>
                            <small class="book-subtitle-help">Choose a color, or use Default to keep the current subtitle styling.</small>
                            @error('subtitle')<p class="error">{{ $message }}</p>@enderror
                            @error('subtitle_color')<p class="error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="slug">Book Code <span class="required-mark">*</span></label>
                        <input id="slug" name="slug" value="{{ $initialBookCode }}" placeholder="{{ $suggestedBookCode }}" required>
                        <small class="muted" id="book-url-preview" style="display:block;margin-top:4px;font-size:12px">Book Code identifies the book after <strong>?</strong> in these fixed URLs: <strong>/book-view.php?{{ $initialBookCode }}</strong> · <strong>/chapter-view.php?{{ $initialBookCode }}.01</strong></small>
                        @error('slug')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="category">Subject / Category <span class="required-mark">*</span></label>
                        <input id="category" name="category" list="book-subjects" value="{{ old('category') }}" placeholder="e.g. Science, History" required maxlength="120">
                        <datalist id="book-subjects">@foreach($subjects as $subject)<option value="{{ $subject }}">@endforeach</datalist>
                        @error('category')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="about-book-field">
                        <label for="about_book">About this book <span class="field-optional">(Optional)</span></label>
                        <textarea id="about_book" name="about_book" rows="4" maxlength="2000" placeholder="Add the description shown in the book Overview.">{{ old('about_book') }}</textarea>
                        <small class="muted">Shown in the Overview tab under About this book.</small>
                        @error('about_book')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="book_type">Book Type <span class="required-mark">*</span></label>
                        <select id="book_type" name="book_type" data-book-type required>
                            @foreach(config('rasa_publishing.book_types') as $type => $label)
                                <option value="{{ $type }}" @selected($selectedBookType === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <small class="muted" style="display:block;margin-top:4px;font-size:12px">Authored = same authors for whole book · Edited = separate authors per chapter.</small>
                    </div>
                    <div>
                        <label for="published_year">Publication Year <span class="required-mark" data-year-required-mark @if(old('publication_date')) hidden @endif>*</span></label>
                        <input id="published_year" name="published_year" type="number" min="1000" max="9999" value="{{ old('published_year', date('Y')) }}" data-publication-year @required(!old('publication_date'))>
                        @error('published_year')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="doi">Book DOI <span class="field-optional">(Required to publish authored books)</span></label>
                        <input id="doi" name="doi" value="{{ $initialBookDoi }}" data-doi-prefix="{{ $doiPrefix }}" placeholder="{{ $doiPrefix }}/rasabooks.{{ date('Y') }}.{{ $suggestedBookCode }}" maxlength="255">
                        <small class="muted" style="display:block;margin-top:4px;font-size:12px">Auto-formatted from Book Code when it fits the DOI field (e.g. <strong>{{ $doiPrefix }}/rasabooks.{{ date('Y') }}.{{ $suggestedBookCode }}</strong>); enter a DOI separately for a long Book Code.</small>
                        @error('doi')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="publication_status">Initial Status</label>
                        <select id="publication_status" name="publication_status" required>
                            @foreach(config('rasa_publishing.book_statuses') as $status => $label)
                                @if($status !== 'published')
                                    <option value="{{ $status }}" @selected(old('publication_status', 'draft') === $status)>{{ $label }}</option>
                                @else
                                    <option value="{{ $status }}" disabled>{{ $label }} (publish after adding chapters)</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="admin-form-section" aria-labelledby="create-book-contributors-heading">
                <h3 id="create-book-contributors-heading">2. Author(s) or Editor(s)</h3>
                <p class="muted">Enter the main name(s) below. Affiliation, ORCID, and bio are optional.</p>
                <fieldset class="contributor-group" data-book-contributor-group="authored" @if($selectedBookType !== 'authored') hidden disabled @endif>
                    <legend>Book Authors <span class="required-mark">*</span></legend>
                    @include('admin.partials.contributor-fields', [
                        'fieldPrefix' => 'book_contributors',
                        'contributors' => old('book_contributors', $contributorDefaults),
                        'addLabel' => '+ Add Another Author',
                    ])
                </fieldset>

                <fieldset class="contributor-group" data-book-contributor-group="edited" @if($selectedBookType !== 'edited') hidden disabled @endif>
                    <legend>Volume Editors <span class="required-mark">*</span></legend>
                    @include('admin.partials.contributor-fields', [
                        'fieldPrefix' => 'volume_editors',
                        'contributors' => old('volume_editors', $contributorDefaults),
                        'addLabel' => '+ Add Another Editor',
                    ])
                </fieldset>
            </section>

            @error('book_contributors')<p class="error">{{ $message }}</p>@enderror
            @error('volume_editors')<p class="error">{{ $message }}</p>@enderror

            <section class="admin-form-section" aria-labelledby="create-book-cover-heading">
                <h3 id="create-book-cover-heading">3. Cover Image <span class="field-optional">(Optional)</span></h3>
                <p class="muted">Upload a cover image (recommended under 2 MB). You can skip this and add it later.</p>
                <label class="cover-field-label" for="cover_image">Book Cover Image <span class="field-optional">(Optional)</span></label>
                <div class="cover-upload-layout">
                    <label class="cover-dropzone" for="cover_image">
                        <img class="cover-preview-image" alt="Selected book cover preview">
                        <span class="cover-dropzone-placeholder">
                            <svg viewBox="0 0 32 32" fill="none" aria-hidden="true"><path d="M16 21V5m0 0-6 6m6-6 6 6" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/><path d="M7 18v7a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>
                            <strong>Choose cover image or drag &amp; drop here</strong>
                            <small>JPG, PNG or WebP</small>
                            <span class="choose-file-pill">Choose File</span>
                        </span>
                    </label>
                </div>
                <input class="cover-file-input" id="cover_image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
                <div style="margin-top:12px">
                    <label for="cover_alt_text">Cover Description / Alt Text <span class="field-optional">(Required only if uploading a cover)</span></label>
                    <input id="cover_alt_text" name="cover_alt_text" value="{{ old('cover_alt_text') }}" maxlength="255" placeholder="Short description of the cover image">
                    @error('cover_alt_text')<p class="error">{{ $message }}</p>@enderror
                    @error('cover_image')<p class="error">{{ $message }}</p>@enderror
                </div>
            </section>

            <details class="optional-fields-group" @if($hasAdvancedBookErrors) open @endif>
                <summary>Optional Publishing &amp; Academic Details (ISBN, Edition, Series)</summary>
                <div class="create-book-fields" style="margin-top:14px">
                    <div>
                        <label for="publication_date">Exact Publication Date <span class="field-optional">(Optional)</span></label>
                        <input id="publication_date" name="publication_date" type="date" value="{{ old('publication_date') }}" data-publication-date>
                    </div>
                    <div>
                        <label for="ebook_isbn">eISBN / Digital ISBN <span class="field-optional">(Optional)</span></label>
                        <input id="ebook_isbn" name="ebook_isbn" value="{{ old('ebook_isbn', old('isbn')) }}" maxlength="32">
                    </div>
                    <div>
                        <label for="print_isbn">Print ISBN <span class="field-optional">(Optional)</span></label>
                        <input id="print_isbn" name="print_isbn" value="{{ old('print_isbn') }}" maxlength="32">
                    </div>
                    <div>
                        <label for="edition_number">Edition Number <span class="field-optional">(Optional)</span></label>
                        <input id="edition_number" name="edition_number" type="number" min="1" max="65535" value="{{ old('edition_number') }}">
                    </div>
                    <div>
                        <label for="volume_number">Volume Number <span class="field-optional">(Optional)</span></label>
                        <input id="volume_number" name="volume_number" type="number" min="1" max="65535" value="{{ old('volume_number') }}">
                    </div>
                    <div>
                        <label for="issue_number">Issue Number <span class="field-optional">(Optional)</span></label>
                        <input id="issue_number" name="issue_number" type="number" min="1" max="65535" value="{{ old('issue_number') }}">
                    </div>
                    <div>
                        <label for="series_name">Series Name <span class="field-optional">(Optional)</span></label>
                        <input id="series_name" name="series_name" value="{{ old('series_name') }}" maxlength="255">
                    </div>
                    <div>
                        <label for="series_issn">Series ISSN <span class="field-optional">(Optional)</span></label>
                        <input id="series_issn" name="series_issn" value="{{ old('series_issn') }}" maxlength="16">
                    </div>
                    <div>
                        <label for="publication_language">Language <span class="field-optional">(Optional)</span></label>
                        <input id="publication_language" name="publication_language" value="{{ old('publication_language', 'en') }}" placeholder="en" maxlength="12">
                    </div>
                </div>
            </details>

            <div class="actions create-book-actions">
                <button class="button-primary" type="submit">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true"><path d="M5 4.5c3-.9 5.3-.4 7 1.2v14c-1.7-1.6-4-2.1-7-1.2v-14Zm14 0c-3-.9-5.3-.4-7 1.2v14c1.7-1.6 4-2.1 7-1.2v-14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                    Save Details and Continue
                </button>
                <a class="button button-secondary" href="{{ route('admin.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var codeInput = document.getElementById('slug');
        var doiInput = document.getElementById('doi');
        var yearInput = document.getElementById('published_year');
        var dateInput = document.getElementById('publication_date');
        var urlPreview = document.getElementById('book-url-preview');
        if (!codeInput || !doiInput) return;

        var prefix = doiInput.getAttribute('data-doi-prefix') || '10.67511';
        var buildDoi = function (code, year) {
            var doi = prefix + '/rasabooks.' + year + '.' + code;
            return doi.length <= 255 ? doi : '';
        };
        var currentYear = function () {
            if (dateInput && dateInput.value && /^\d{4}/.test(dateInput.value)) return dateInput.value.slice(0, 4);
            return (yearInput && yearInput.value) || String(new Date().getFullYear());
        };
        var doiManuallyEdited = false;
        doiInput.addEventListener('input', function () {
            var expected = buildDoi((codeInput.value || '').trim(), currentYear());
            doiManuallyEdited = doiInput.value.trim() !== '' && doiInput.value.trim() !== expected;
        });
        var syncBookCode = function () {
            var code = (codeInput.value || '').trim() || '{{ $suggestedBookCode }}';
            if (urlPreview) {
                urlPreview.innerHTML = 'Landing URL: <strong>/book-view.php?' + code + '</strong> · Chapters: <strong>/chapter-view.php?' + code + '.01</strong>';
            }
            if (!doiManuallyEdited) {
                doiInput.value = buildDoi(code, currentYear());
            }
        };
        codeInput.addEventListener('input', syncBookCode);
        if (yearInput) yearInput.addEventListener('input', syncBookCode);
        if (dateInput) dateInput.addEventListener('change', syncBookCode);
    });
</script>
@endsection
