@extends('portal.layout')

@section('title', 'Category SEO Management | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.publisher-settings.edit') }}"><span aria-hidden="true">←</span> Publisher Settings</a>
    <div class="create-book-heading">
        <div>
            <h1>Category SEO Management</h1>
            <p>Customize SEO titles, meta descriptions, canonicals, and robots directives for each subject category page.</p>
        </div>
    </div>

    @if($errors->any())
        <div class="alert error" role="alert">
            <strong>Please review the highlighted fields:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @foreach($categories as $category)
        <section class="card create-book-card" style="margin-bottom:18px" aria-label="SEO settings for {{ $category['name'] }}">
            <div class="materials-card-head">
                <div>
                    <h2>{{ $category['name'] }}</h2>
                    <p class="materials-card-sub">/categories/{{ $category['slug'] }} · {{ $category['book_count'] }} {{ $category['book_count'] === 1 ? 'book' : 'books' }}</p>
                </div>
                <a class="button secondary" href="{{ url('/categories/'.$category['slug']) }}" target="_blank" rel="noreferrer">View Category</a>
            </div>
            <form method="post" action="{{ route('admin.seo.categories.update') }}">
                @csrf @method('put')
                <input type="hidden" name="name" value="{{ $category['name'] }}">
                <div class="create-book-fields">
                    <div>
                        <label for="cat-slug-{{ $loop->index }}">URL Slug</label>
                        <input id="cat-slug-{{ $loop->index }}" name="slug" value="{{ old('name') === $category['name'] ? old('slug') : $category['slug'] }}" required maxlength="140">
                    </div>
                    <div>
                        <label for="cat-title-{{ $loop->index }}">SEO Title</label>
                        <input id="cat-title-{{ $loop->index }}" name="seo_title" value="{{ old('name') === $category['name'] ? old('seo_title') : ($category['seo_title'] ?? '') }}" maxlength="255" placeholder="{{ $category['name'] }} Open-Access eBooks | RASA Books">
                    </div>
                    <div>
                        <label for="cat-keyword-{{ $loop->index }}">Focus Keyword</label>
                        <input id="cat-keyword-{{ $loop->index }}" name="focus_keyword" value="{{ old('name') === $category['name'] ? old('focus_keyword') : ($category['focus_keyword'] ?? '') }}" maxlength="120" placeholder="Editorial keyword guidance">
                    </div>
                    <div>
                        <label for="cat-canonical-{{ $loop->index }}">Canonical URL</label>
                        <input id="cat-canonical-{{ $loop->index }}" name="canonical_url" value="{{ old('name') === $category['name'] ? old('canonical_url') : ($category['canonical_url'] ?? '') }}" maxlength="500" placeholder="Leave blank for default">
                    </div>
                    <div>
                        <label for="cat-og-{{ $loop->index }}">Open Graph Image URL</label>
                        <input id="cat-og-{{ $loop->index }}" name="og_image" value="{{ old('name') === $category['name'] ? old('og_image') : ($category['og_image'] ?? '') }}" maxlength="500" placeholder="/downloads/og-default.jpg">
                    </div>
                    <div>
                        <label for="cat-robots-{{ $loop->index }}">Meta Robots</label>
                        <select id="cat-robots-{{ $loop->index }}" name="meta_robots">
                            @php($selectedRobots = old('name') === $category['name'] ? old('meta_robots') : ($category['meta_robots'] ?? ''))
                            <option value="" @selected($selectedRobots === '')>Default (index, follow)</option>
                            <option value="index, follow" @selected($selectedRobots === 'index, follow')>index, follow</option>
                            <option value="noindex, follow" @selected($selectedRobots === 'noindex, follow')>noindex, follow</option>
                            <option value="noindex, nofollow" @selected($selectedRobots === 'noindex, nofollow')>noindex, nofollow</option>
                        </select>
                    </div>
                </div>
                <label for="cat-desc-{{ $loop->index }}" style="margin-top:14px">Category Description</label>
                <textarea id="cat-desc-{{ $loop->index }}" name="description" rows="2" maxlength="2000">{{ old('name') === $category['name'] ? old('description') : ($category['description'] ?? '') }}</textarea>

                <label for="cat-metadesc-{{ $loop->index }}" style="margin-top:12px">Meta Description</label>
                <textarea id="cat-metadesc-{{ $loop->index }}" name="meta_description" rows="2" maxlength="500" placeholder="Recommended 120–160 characters">{{ old('name') === $category['name'] ? old('meta_description') : ($category['meta_description'] ?? '') }}</textarea>

                <div class="actions create-book-actions">
                    <button class="button-primary" type="submit">Save {{ $category['name'] }} SEO</button>
                </div>
            </form>
        </section>
    @endforeach
</div>
@endsection
