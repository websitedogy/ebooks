@php($selectedBookType = old('book_type', $book->book_type))
@php($contributorFields = ['full_name', 'first_name', 'last_name', 'contributor_order', 'orcid_id', 'institution', 'department', 'city', 'state', 'country', 'email', 'biography', 'corresponding_author'])
@php($savedAuthors = $book->authors()->get()->map(fn ($contributor) => $contributor->only($contributorFields))->all())
@php($savedEditors = $book->editors()->get()->map(fn ($contributor) => $contributor->only($contributorFields))->all())
@php($doiPrefix = $book->doi_prefix ?: \App\Models\PublisherSetting::current()->doi_prefix)
@php($formErrors = collect($errors->getMessages())->except(['publish'])->flatten()->all())
@php($hasAdvancedBookErrors = $errors->hasAny(['publication_date', 'ebook_isbn', 'edition_number', 'volume_number', 'issue_number', 'series_name', 'series_issn', 'print_isbn', 'publication_language', 'publication_status', 'preliminary_pdf']))
@php($preliminaryPageCount = $book->materials()->where('category', 'preliminary_page')->whereNotNull('storage_path')->count())
<section class="card create-book-card">
    <h2 class="create-book-card-heading">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3.5h8l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M14 3.5v5h5M8 13h8m-8 4h8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        Book Details and Contributors
    </h2>
    @if($formErrors !== [])
        <div class="alert error" role="alert">
            <strong>Please review the highlighted fields:</strong>
            <ul>@foreach($formErrors as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="post" action="{{ route('admin.books.update', $book) }}" enctype="multipart/form-data">
        @csrf @method('put')
        @php($subtitleColor = old('subtitle_color', $book->subtitle_color ?? ''))
        <section class="admin-form-section" aria-labelledby="edit-book-basics-heading">
            <h3 id="edit-book-basics-heading">1. Essential Book Info</h3>
            <p class="muted">Update the main details below, then click <strong>Save Book Details</strong> at the bottom before publishing.</p>
            <div class="create-book-fields">
            <div class="book-title-subtitle-fields">
                <div>
                    <label for="edit-title">Book Title <span class="required-mark">*</span></label>
                    <input id="edit-title" name="title" value="{{ old('title', $book->title) }}" required maxlength="255">
                    @error('title')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="book-subtitle-field">
                    <label for="edit-subtitle">Subtitle <span class="field-optional">(Optional)</span></label>
                    <div class="book-subtitle-control" data-subtitle-color-control>
                        <input class="book-subtitle-text" id="edit-subtitle" name="subtitle" value="{{ old('subtitle', $book->subtitle) }}" maxlength="255">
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
                <label for="edit-slug">Book Code <span class="required-mark">*</span></label>
                <input id="edit-slug" name="slug" value="{{ old('slug', $book->slug) }}" required>
                <small class="muted" style="display:block;margin-top:4px;font-size:12px">Book Code identifies the book after <strong>?</strong> in these fixed URLs: <strong>/book-view.php?{{ old('slug', $book->slug) }}</strong> · chapters auto-number as <strong>{{ old('slug', $book->slug) }}.01</strong>, <strong>.02</strong></small>
                @error('slug')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="edit-category">Subject / Category <span class="required-mark">*</span></label>
                <input id="edit-category" name="category" list="edit-book-subjects" value="{{ old('category', $book->category) }}" required maxlength="120">
                @if(isset($subjects) && $subjects->isNotEmpty())
                    <datalist id="edit-book-subjects">@foreach($subjects as $subject)<option value="{{ $subject }}">@endforeach</datalist>
                @endif
                @error('category')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="about-book-field">
                <label for="edit-about-book">About this book <span class="field-optional">(Optional)</span></label>
                <textarea id="edit-about-book" name="about_book" rows="4" maxlength="2000" placeholder="Add the description shown in the book Overview.">{{ old('about_book', $book->about_book) }}</textarea>
                <small class="muted">Shown in the Overview tab under About this book.</small>
                @error('about_book')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="edit-book-type">Book Type <span class="required-mark">*</span></label>
                <select id="edit-book-type" name="book_type" data-book-type required>
                    @foreach(config('rasa_publishing.book_types') as $type => $label)
                        <option value="{{ $type }}" @selected($selectedBookType === $type)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('book_type')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="edit-published-year">Publication Year <span class="required-mark" data-year-required-mark @if(old('publication_date', $book->publication_date?->toDateString())) hidden @endif>*</span></label>
                <input id="edit-published-year" name="published_year" type="number" min="1000" max="9999" value="{{ old('published_year', $book->published_year) }}" data-publication-year @required(!old('publication_date', $book->publication_date?->toDateString()))>
                @error('published_year')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="edit-book-doi">Book DOI <span class="field-optional">(Required to publish authored books)</span></label>
                <input id="edit-book-doi" name="doi" value="{{ old('doi', $book->doi) }}" placeholder="{{ $doiPrefix }}/rasabooks.{{ $book->published_year }}.{{ $book->slug }}" maxlength="255">
                <small class="muted" style="display:block;margin-top:4px;font-size:12px">Must start with <strong>{{ $doiPrefix }}/</strong> (e.g. {{ $doiPrefix }}/rasabooks.{{ $book->published_year }}.{{ $book->slug }}).</small>
                @error('doi')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="edit-status">Status</label>
                <select id="edit-status" name="publication_status">
                    @foreach(config('rasa_publishing.book_statuses') as $status => $label)
                        @if($status === 'published')
                            <option value="published" disabled @selected($book->publication_status === 'published')>Published (use Publish bar above)</option>
                        @else
                            <option value="{{ $status }}" @selected(old('publication_status', $book->publication_status) === $status)>{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
                @error('publication_status')<p class="error">{{ $message }}</p>@enderror
            </div>
            </div>
        </section>

        <section class="admin-form-section" aria-labelledby="edit-book-contributors-heading">
            <h3 id="edit-book-contributors-heading">2. Author(s) or Editor(s)</h3>
            <p class="muted">Manage book authors (or volume editors for edited volumes). Chapter authors are managed in Chapters &amp; Content.</p>
            <fieldset class="contributor-group" data-book-contributor-group="authored" @if($selectedBookType !== 'authored') hidden disabled @endif>
                <legend>Book Authors <span class="required-mark">*</span></legend>
                @include('admin.partials.contributor-fields', [
                    'fieldPrefix' => 'book_contributors',
                    'contributors' => old('book_contributors', $savedAuthors ?: [['full_name' => '']]),
                    'addLabel' => '+ Add Another Author',
                ])
            </fieldset>
            <fieldset class="contributor-group" data-book-contributor-group="edited" @if($selectedBookType !== 'edited') hidden disabled @endif>
                <legend>Volume Editors <span class="required-mark">*</span></legend>
                @include('admin.partials.contributor-fields', [
                    'fieldPrefix' => 'volume_editors',
                    'contributors' => old('volume_editors', $savedEditors ?: [['full_name' => '']]),
                    'addLabel' => '+ Add Another Editor',
                ])
            </fieldset>
        </section>

        <section class="admin-form-section" aria-labelledby="edit-book-files-heading">
            <h3 id="edit-book-files-heading">3. Cover Image <span class="field-optional">(Optional)</span></h3>
            <div class="book-file-field" style="margin-top:10px">
                <label for="edit-cover-image">Book Cover Image</label>
                @if($book->cover_image)
                    <p style="margin:0 0 8px;font-size:13px">Current cover: <a href="{{ route('books.cover', $book) }}" target="_blank" rel="noreferrer">View cover</a></p>
                @endif
                <input id="edit-cover-image" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
                <label for="cover_alt_text" style="margin-top:10px">Cover Description / Alt Text <span class="field-optional">(Required if uploading a cover)</span></label>
                <input id="cover_alt_text" name="cover_alt_text" value="{{ old('cover_alt_text', $book->cover_alt_text) }}" maxlength="255">
                @error('cover_image')<p class="error">{{ $message }}</p>@enderror
                @error('cover_alt_text')<p class="error">{{ $message }}</p>@enderror
            </div>
        </section>

        <details class="optional-fields-group" @if($hasAdvancedBookErrors) open @endif>
            <summary>Optional Publishing &amp; Academic Details (ISBN, Edition, Series, Intro PDF)</summary>
            <div class="create-book-fields" style="margin-top:14px">
                <div>
                    <label for="edit-publication-date">Exact Publication Date <span class="field-optional">(Optional)</span></label>
                    <input id="edit-publication-date" name="publication_date" type="date" value="{{ old('publication_date', $book->publication_date?->toDateString()) }}" data-publication-date>
                    @error('publication_date')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="edit-ebook-isbn">eISBN / Digital ISBN <span class="field-optional">(Optional)</span></label>
                    <input id="edit-ebook-isbn" name="ebook_isbn" value="{{ old('ebook_isbn', $book->ebook_isbn) }}" maxlength="32">
                    @error('ebook_isbn')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="edit-print-isbn">Print ISBN <span class="field-optional">(Optional)</span></label>
                    <input id="edit-print-isbn" name="print_isbn" value="{{ old('print_isbn', $book->print_isbn) }}" maxlength="32">
                </div>
                <div>
                    <label for="edit-edition">Edition Number <span class="field-optional">(Optional)</span></label>
                    <input id="edit-edition" name="edition_number" type="number" min="1" max="65535" value="{{ old('edition_number', $book->edition_number) }}">
                </div>
                <div>
                    <label for="edit-volume">Volume Number <span class="field-optional">(Optional)</span></label>
                    <input id="edit-volume" name="volume_number" type="number" min="1" max="65535" value="{{ old('volume_number', $book->volume_number) }}">
                </div>
                <div>
                    <label for="edit-issue">Issue Number <span class="field-optional">(Optional)</span></label>
                    <input id="edit-issue" name="issue_number" type="number" min="1" max="65535" value="{{ old('issue_number', $book->issue_number) }}">
                </div>
                <div>
                    <label for="edit-series">Series Name <span class="field-optional">(Optional)</span></label>
                    <input id="edit-series" name="series_name" value="{{ old('series_name', $book->series_name) }}" maxlength="255">
                </div>
                <div>
                    <label for="edit-series-issn">Series ISSN <span class="field-optional">(Optional)</span></label>
                    <input id="edit-series-issn" name="series_issn" value="{{ old('series_issn', $book->series_issn) }}" placeholder="0000-0000" maxlength="16">
                    @error('series_issn')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="edit-language">Language <span class="field-optional">(Optional)</span></label>
                    <input id="edit-language" name="publication_language" value="{{ old('publication_language', $book->publication_language) }}" placeholder="en" maxlength="12">
                </div>
            </div>
            <div class="book-file-field" style="margin-top:14px">
                <label for="edit-preliminary-pdf">Preliminary Pages PDF <span class="field-optional">(Optional — or manage in Step 3)</span></label>
                <p class="muted" style="margin:0 0 8px;font-size:12px">
                    {{ $preliminaryPageCount > 0 ? $preliminaryPageCount.' preliminary pages ready.' : 'No preliminary PDF uploaded yet.' }}
                    <a href="{{ route('admin.books.materials.edit', $book) }}">Manage pages &amp; files</a>
                </p>
                <input id="edit-preliminary-pdf" name="preliminary_pdf" type="file" accept=".pdf,application/pdf">
                @error('preliminary_pdf')<p class="error">{{ $message }}</p>@enderror
            </div>
        </details>
        @error('book_contributors')<p class="error">{{ $message }}</p>@enderror
        @error('volume_editors')<p class="error">{{ $message }}</p>@enderror
        <div class="actions create-book-actions">
            <button class="button-primary" type="submit">Save Book Details</button>
            <a class="button button-secondary" href="{{ route('admin.books.workflow', $book) }}">Back to Setup</a>
        </div>
    </form>
</section>
