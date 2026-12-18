@php($indexNumber = $nodeIndexMap[$node->id] ?? '')
@php($displayIndexNumber = $node->depth >= 2 && Str::startsWith($indexNumber, '1.') ? substr($indexNumber, 2) : $indexNumber)
@php($levelLabel = match (true) {
    $node->depth === 1 => 'Chapter',
    $node->depth === 2 => 'Topic',
    $node->depth === 3 => 'Sub-topic',
    default => 'Sub-topic (L'.$node->depth.')',
})
@php($childActionLabel = match (true) {
    $node->depth === 1 => '+ Add Topic',
    $node->depth === 2 => '+ Add Sub-topic',
    default => '+ Add Deeper',
})
@php($plainContent = trim(strip_tags((string) $node->content_html)))
<tr>
    <td><span class="badge">{{ $levelLabel }}</span></td>
    <td class="chapter-table-title" style="padding-left:{{ 10 + (min($node->depth - 1, 12) * 16) }}px">
        @if($indexNumber !== '')
            <span class="muted" style="margin-right:6px">{{ $node->depth === 1 ? 'Chapter '.$indexNumber.':' : $displayIndexNumber.'.' }}</span>
        @endif
        {{ $node->title }}
    </td>
    <td class="chapter-table-content">{{ $plainContent !== '' ? Str::limit($plainContent, 120) : '—' }}</td>
    <td>{{ $node->citation_doi ?: '—' }}</td>
    <td>
        <div class="chapter-row-actions">
            <a class="button secondary" href="{{ route('admin.nodes.edit', $node) }}">Edit</a>
            <a class="button secondary" href="{{ route('admin.nodes.create', ['book' => $node->book_id, 'parent_id' => $node->id]) }}" title="Add directly inside {{ $node->title }}">{{ $childActionLabel }}</a>
            <form method="post" action="{{ route('admin.nodes.delete', $node) }}" onsubmit="return confirm('Delete this item and all nested topics inside it?')">
                @csrf @method('delete')
                <button class="secondary" type="submit">Delete</button>
            </form>
        </div>
    </td>
</tr>
