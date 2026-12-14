@extends('portal.layout')

@section('title', 'Dashboard | RASA Ebooks')

@section('content')
@php($adminUser = auth()->user())
@php($adminInitials = strtoupper(substr((string) ($adminUser?->name ?: 'RA'), 0, 2)))
@php($totalForChart = max(1, (int) $stats['total_books']))
@php($pubPct = round(($stats['published'] / $totalForChart) * 100))
@php($revPct = round(($stats['review'] / $totalForChart) * 100))
@php($draftPct = max(0, 100 - $pubPct - $revPct))
@php($circumference = 2 * pi() * 48)
@php($pubDash = ($stats['published'] / $totalForChart) * $circumference)
@php($revDash = ($stats['review'] / $totalForChart) * $circumference)
@php($draftDash = max(0, $circumference - $pubDash - $revDash))

<div class="admin-dashboard-header" style="margin-bottom:16px">
    <div class="dash-help-wrap">
        <h1 style="margin:0">Dashboard</h1>
        <button type="button" class="dash-help-btn" id="dash-help-toggle" aria-expanded="false" aria-controls="dash-help-popover" aria-label="How publishing works" title="How it works">
            <svg viewBox="0 0 24 24" fill="none" width="15" height="15" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
        </button>
        <div class="dash-help-popover" id="dash-help-popover" role="region" aria-label="How publishing works" hidden>
            <div class="wizard-stepper">
                <strong style="font-size:12px;color:#10294f;margin-right:4px">How it works:</strong>
                <a class="wizard-step is-current" href="{{ route('admin.books.create') }}" style="text-decoration:none"><span class="wizard-step-num">1</span> Create Book</a>
                <span class="wizard-arrow" aria-hidden="true">→</span>
                <a class="wizard-step" href="{{ route('admin.chapters.index') }}" style="text-decoration:none"><span class="wizard-step-num">2</span> Add Chapters</a>
                <span class="wizard-arrow" aria-hidden="true">→</span>
                <span class="wizard-step"><span class="wizard-step-num">3</span> Open Book Setup &amp; Publish</span>
            </div>
        </div>
    </div>
    <a class="button admin-add-book-button" href="{{ route('admin.books.create') }}">+ Add Book Details</a>
</div>

<section class="dash-kpi-grid" aria-label="Collection summary">
    <div class="dash-kpi-card">
        <span class="dash-kpi-icon dash-kpi-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M5 4.5c3-.9 5.3-.4 7 1.2v14c-1.7-1.6-4-2.1-7-1.2v-14Zm14 0c-3-.9-5.3-.4-7 1.2v14c1.7-1.6 4-2.1 7-1.2v-14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
        <span><strong class="dash-kpi-value">{{ $stats['total_books'] }}</strong><span class="dash-kpi-label">Total Ebooks</span></span>
    </div>
    <div class="dash-kpi-card">
        <span class="dash-kpi-icon dash-kpi-blue" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m12 3 9 5-9 5-9-5 9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg></span>
        <span><strong class="dash-kpi-value">{{ $stats['total_sections'] }}</strong><span class="dash-kpi-label">Total Sections</span></span>
    </div>
    <div class="dash-kpi-card">
        <span class="dash-kpi-icon dash-kpi-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="m8.5 12.2 2.4 2.4 4.8-4.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <span><strong class="dash-kpi-value">{{ $stats['published'] }}</strong><span class="dash-kpi-label">Published</span></span>
    </div>
    <div class="dash-kpi-card">
        <span class="dash-kpi-icon dash-kpi-amber" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/><path d="M12 7.5v5l3 2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
        <span><strong class="dash-kpi-value">{{ $stats['review'] }}</strong><span class="dash-kpi-label">In Review</span></span>
    </div>
</section>

<div class="dash-books-head" id="all-books" style="flex-wrap:wrap">
    <div style="display:flex;align-items:center;gap:12px">
        <h2 class="admin-section-title" style="margin:0">All Ebooks</h2>
        @if(request('q'))
            <a href="{{ route('admin.index') }}#all-books" style="font-size:13px;font-weight:700;text-decoration:none">Clear filter ×</a>
        @endif
    </div>
    <form class="dash-search" method="get" action="{{ route('admin.index') }}" style="max-width:340px">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <input id="admin-dashboard-search" name="q" value="{{ request('q') }}" placeholder="Search books or authors..." aria-label="Filter collection">
        <span class="dash-kbd">Ctrl + K</span>
    </form>
</div>
<section class="card" style="margin-top:8px">
    <div class="table-scroll">
        <table class="admin-books-table">
            <thead><tr><th>Book</th><th>Status</th><th>Progress / Next Step</th><th>Last Updated</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($books as $book)
                @php($nextHint = match (true) {
                    $book->publication_status === 'published' => 'Live on public website',
                    $book->publication_status === 'archived' => 'Archived (hidden from public)',
                    $book->nodes_count === 0 => 'Next: Add Chapter 1',
                    $book->publication_status === 'review' => 'Next: Ready to publish',
                    default => 'Next: Submit for review',
                })
                <tr>
                    <td data-label="Book">
                        <div class="dash-book-cell">
                            @if($book->cover_image)
                                <img class="dash-book-thumb" src="{{ route('books.cover', $book) }}" alt="">
                            @else
                                <span class="dash-book-thumb-fallback" aria-hidden="true">{{ strtoupper(substr($book->title, 0, 2)) }}</span>
                            @endif
                            <div>
                                <strong>{{ $book->title }}</strong><br>
                                <span class="muted">{{ str_replace("\n", ', ', $book->author ?: 'No contributors yet') }}</span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Status">
                        <span class="status-pill {{ $book->publication_status }}">{{ str_replace('_', ' ', ucfirst($book->publication_status)) }}</span>
                    </td>
                    <td data-label="Progress">
                        <strong>{{ $book->nodes_count }} {{ \Illuminate\Support\Str::plural('section', $book->nodes_count) }}</strong>
                        <span class="dash-step-hint">{{ $nextHint }}</span>
                    </td>
                    <td data-label="Updated">{{ $book->updated_at?->format('M d, Y') }}</td>
                    <td data-label="Action">
                        <div class="dash-row-actions">
                            <a class="button" style="padding:7px 12px;font-size:12px;background:#123b70" href="{{ route('admin.books.workflow', $book) }}">Manage Book</a>
                            <a class="button secondary" style="padding:7px 11px;font-size:12px" href="{{ route('admin.books.edit', $book) }}#chapter-editor">Chapters</a>
                            @if($book->nodes_count > 0)
                                <a class="dash-icon-btn" href="{{ route('admin.books.preview', $book) }}" target="_blank" rel="noreferrer" title="Preview reader" aria-label="Preview {{ $book->title }}">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M2 12s3.8-6.5 10-6.5S22 12 22 12s-3.8 6.5-10 6.5S2 12 2 12Z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="2.8" stroke="currentColor" stroke-width="1.8"/></svg>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">{{ request('q') ? 'No books match your search.' : 'No books yet. Click "+ Add Book Details" above to create your first book.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($books->hasPages())
        <div class="admin-pagination-bar">
            <span class="muted">Showing {{ $books->firstItem() }}–{{ $books->lastItem() }} of {{ $books->total() }}</span>
            {{ $books->links('pagination::default') }}
        </div>
    @endif
</section>

<details class="dash-analytics-panel" id="analytics-reports">
    <summary>
        <span>Publishing Activity &amp; Status Analytics</span>
        <span class="muted" style="font-size:12px;font-weight:600">Click to expand charts</span>
    </summary>
    <div class="dash-analytics-body">
        <section class="dash-charts-grid" aria-label="Publishing analytics">
            <div class="dash-chart-card">
                <h3>Publishing Activity</h3>
                <div class="dash-bars-wrap">
                    @foreach($stats['activity'] as $month)
                        @php($chapPct = round(($month['chapters'] / $stats['max_activity']) * 100))
                        @php($pubBarPct = round(($month['published'] / $stats['max_activity']) * 100))
                        <div class="dash-bar-col" title="{{ $month['label'] }}: {{ $month['chapters'] }} sections added, {{ $month['published'] }} books published">
                            <div class="dash-bar-stack">
                                <div class="dash-bar-chapters" style="height:{{ $chapPct }}%"></div>
                                <div class="dash-bar-published" style="height:{{ $pubBarPct }}%"></div>
                            </div>
                            <span class="dash-bar-label">{{ $month['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="dash-legend">
                    <span><i class="dash-dot" style="background:#b8c6d8"></i>Chapters Added</span>
                    <span><i class="dash-dot" style="background:#123b70"></i>Ebooks Published</span>
                </div>
            </div>
            <div class="dash-chart-card">
                <h3>Book Status</h3>
                <div class="dash-donut-layout">
                    <div class="dash-donut">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle cx="60" cy="60" r="48" fill="none" stroke="#e5ebf3" stroke-width="14"/>
                            @if($stats['total_books'] > 0)
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#1d8a4e" stroke-width="14"
                                    stroke-dasharray="{{ $pubDash }} {{ $circumference }}" stroke-dashoffset="0"/>
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#123b70" stroke-width="14"
                                    stroke-dasharray="{{ $revDash }} {{ $circumference }}" stroke-dashoffset="-{{ $pubDash }}"/>
                                <circle cx="60" cy="60" r="48" fill="none" stroke="#94a3b8" stroke-width="14"
                                    stroke-dasharray="{{ $draftDash }} {{ $circumference }}" stroke-dashoffset="-{{ $pubDash + $revDash }}"/>
                            @endif
                        </svg>
                        <div class="dash-donut-center">
                            <strong>{{ $stats['total_books'] }}</strong>
                            <small>{{ \Illuminate\Support\Str::plural('Book', $stats['total_books']) }}</small>
                        </div>
                    </div>
                    <div class="dash-status-list">
                        <div class="dash-status-row"><span><i class="dash-dot" style="background:#1d8a4e"></i>Published</span><strong>{{ $stats['published'] }} ({{ $stats['total_books'] ? $pubPct : 0 }}%)</strong></div>
                        <div class="dash-status-row"><span><i class="dash-dot" style="background:#123b70"></i>In Review</span><strong>{{ $stats['review'] }} ({{ $stats['total_books'] ? $revPct : 0 }}%)</strong></div>
                        <div class="dash-status-row"><span><i class="dash-dot" style="background:#94a3b8"></i>Draft / Other</span><strong>{{ $stats['draft'] + $stats['archived'] }} ({{ $stats['total_books'] ? $draftPct : 0 }}%)</strong></div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</details>
<script>
    (function () {
        var toggle = document.getElementById('dash-help-toggle');
        var popover = document.getElementById('dash-help-popover');
        if (!toggle || !popover) return;
        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var opening = popover.hidden;
            popover.hidden = !opening;
            toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) {
            if (!popover.hidden && !popover.contains(e.target) && !toggle.contains(e.target)) {
                popover.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !popover.hidden) {
                popover.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    })();
    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            var input = document.getElementById('admin-dashboard-search');
            if (!input) return;
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
</script>
@endsection
