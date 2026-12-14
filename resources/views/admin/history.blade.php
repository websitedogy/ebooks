@extends('portal.layout')

@section('title', 'Pages & History | '.$book->title.' | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.books.edit', $book) }}#chapter-editor"><span aria-hidden="true">←</span> Back to chapters</a>
    <div class="admin-dashboard-header" style="margin-bottom:14px">
        <div>
            <h1>{{ $book->title }}</h1>
            <p class="muted" style="margin:0">Hierarchical outline headings and revision history.</p>
        </div>
    </div>

    <section class="card" aria-label="Book pages">
        <div class="dash-books-head" style="margin-top:0">
            <div>
                <h2 style="margin:0;font-size:20px">Outline — all heading levels ({{ $pages->total() }})</h2>
            </div>
            <a class="button" style="background:#123b70" href="{{ route('admin.nodes.create', $book) }}">+ Add Chapter / Topic</a>
        </div>
        @if($pages->isEmpty())
            <p class="muted" style="margin:0">No chapters or sections have been added yet.</p>
        @else
            <div class="table-scroll">
                <table class="chapter-content-table">
                    <thead><tr><th>Level</th><th>Title</th><th>Content / context</th><th>DOI</th><th>Actions</th></tr></thead>
                    <tbody>
                        @foreach($pages as $pageNode)
                            @include('admin.partials.node-row', ['node' => $pageNode, 'nodeIndexMap' => $nodeIndexMap])
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($pages->hasPages())
                <div class="admin-pagination-bar">
                    <span class="muted">Showing {{ $pages->firstItem() }}–{{ $pages->lastItem() }} of {{ $pages->total() }}</span>
                    {{ $pages->links('pagination::default') }}
                </div>
            @endif
        @endif
    </section>

    <section class="card" aria-label="Revision history">
        <h2 style="font-size:20px;margin-bottom:14px">Revision History ({{ $revisions->total() }})</h2>
        @if($revisions->isEmpty())
            <p class="muted" style="margin:0">No revision history is available yet.</p>
        @else
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Change</th><th>Level</th><th>Title</th><th>Changed by</th><th>Snapshot</th></tr>
                    </thead>
                    <tbody>
                        @foreach($revisions as $revision)
                            @php($snapshot = $revision->after_snapshot ?? $revision->before_snapshot ?? [])
                            @php($level = match (true) { $revision->node_type === 'preliminary_pdf' => 'Preliminary PDF', ((int) ($snapshot['depth'] ?? 1)) === 1 => 'Chapter', ((int) ($snapshot['depth'] ?? 1)) === 2 => 'Title', default => 'Subtitle' })
                            @php($action = match ($revision->action) { 'baseline' => 'Initial snapshot', 'created' => 'Added', 'updated' => 'Updated', 'deleted' => 'Deleted', default => ucfirst($revision->action) })
                            <tr>
                                <td>{{ $revision->created_at->format('M j, Y H:i') }}</td>
                                <td>{{ $action }}</td>
                                <td>{{ $level }}</td>
                                <td>{{ $revision->node_title }}</td>
                                <td>{{ $revision->user?->name ?? 'System / previous record' }}</td>
                                <td>
                                    <details>
                                        <summary>View saved state</summary>
                                        @if($revision->before_snapshot)
                                            <h3>Before</h3>
                                            <pre>{{ json_encode($revision->before_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        @endif
                                        @if($revision->after_snapshot)
                                            <h3>After</h3>
                                            <pre>{{ json_encode($revision->after_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        @endif
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($revisions->hasPages())
                <div class="admin-pagination-bar">
                    <span class="muted">Showing {{ $revisions->firstItem() }}–{{ $revisions->lastItem() }} of {{ $revisions->total() }}</span>
                    {{ $revisions->links('pagination::default') }}
                </div>
            @endif
        @endif
    </section>
</div>
@endsection
