@extends('portal.layout')

@section('title', 'Signed-In Readers | RASA Ebooks')

@section('content')
<div class="create-book-page">
    <a class="admin-breadcrumb" href="{{ route('admin.index') }}"><span aria-hidden="true">←</span> Dashboard</a>
    <div class="admin-dashboard-header" style="margin-bottom:16px">
        <div>
            <h1 style="margin:0 0 4px">Signed-In Readers</h1>
            <p class="muted" style="margin:0">{{ $totalReaders }} {{ \Illuminate\Support\Str::plural('reader', $totalReaders) }} total · {{ $googleReaders }} via Google Sign-In</p>
        </div>
        <form class="dash-search" method="get" action="{{ route('admin.readers.index') }}" style="max-width:320px">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input name="q" value="{{ request('q') }}" placeholder="Search readers or email..." aria-label="Search readers">
        </form>
    </div>

    <section class="card" style="margin-top:8px">
        <div class="table-scroll">
            <table class="admin-books-table">
                <thead>
                    <tr>
                        <th>Reader</th>
                        <th>Email</th>
                        <th>Sign-In</th>
                        <th>Activity</th>
                        <th>Last Active</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($readers as $reader)
                        @php($initials = strtoupper(substr((string) ($reader->name ?: $reader->email ?: 'U'), 0, 2)))
                        <tr>
                            <td data-label="Reader">
                                <div class="dash-book-cell">
                                    @if($reader->avatar_url)
                                        <img src="{{ $reader->avatar_url }}" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:1px solid #dbe4f3">
                                    @else
                                        <span class="dash-book-thumb-fallback" style="width:36px;height:36px;border-radius:50%;flex:0 0 36px" aria-hidden="true">{{ $initials }}</span>
                                    @endif
                                    <div>
                                        <strong>{{ $reader->name ?: 'Reader' }}</strong><br>
                                        <span class="muted" style="font-size:12px">Joined {{ $reader->created_at?->format('M d, Y') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Email">
                                <span>{{ $reader->email }}</span>
                                @if($reader->email_verified_at)
                                    <span class="badge" style="margin-left:6px;background:#eaf8ef;color:#1c7c46">Verified</span>
                                @endif
                            </td>
                            <td data-label="Sign-In">
                                @if($reader->google_id)
                                    <span class="badge" style="background:#eaf2ff;color:#123b70">Google</span>
                                @else
                                    <span class="badge">Account</span>
                                @endif
                            </td>
                            <td data-label="Activity">
                                {{ $reader->reading_progress_count }} {{ \Illuminate\Support\Str::plural('book', $reader->reading_progress_count) }} read ·
                                {{ $reader->bookmarks_count }} {{ \Illuminate\Support\Str::plural('bookmark', $reader->bookmarks_count) }}
                            </td>
                            <td data-label="Last Active">{{ $reader->updated_at?->format('M d, Y · h:i A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">{{ request('q') ? 'No readers match your search.' : 'No readers have signed in yet.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($readers->hasPages())
            <div class="admin-pagination-bar">
                <span class="muted">Showing {{ $readers->firstItem() }}–{{ $readers->lastItem() }} of {{ $readers->total() }}</span>
                {{ $readers->links('pagination::default') }}
            </div>
        @endif
    </section>
</div>
@endsection
