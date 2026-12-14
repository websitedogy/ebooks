@php($outlineLevel = max($node->depth, 1))
@php($headingLevel = $outlineLevel + 1)
@php($headingTag = $headingLevel <= 6 ? 'h'.$headingLevel : 'div')
@php($headingFontSize = match (true) {
    $outlineLevel === 1 => 30,
    $outlineLevel === 2 => 23,
    $outlineLevel === 3 => 20,
    $outlineLevel === 4 => 17,
    $outlineLevel === 5 => 16,
    default => max(14, 16 - (($outlineLevel - 5) * 0.5)),
})
@php($indexNumber = $nodeIndexMap[$node->id] ?? '')
@php($title = $indexNumber !== '' ? ($outlineLevel === 1 ? 'Chapter '.$indexNumber.': '.$node->title : $indexNumber.'. '.$node->title) : $node->title)
<section class="book-preview-node book-preview-node--level-{{ $outlineLevel }}">
    <{{ $headingTag }}
        class="book-preview-node-heading"
        @if($headingLevel > 6) role="heading" aria-level="{{ $headingLevel }}" @endif
        style="margin-left:{{ min(($outlineLevel - 1) * 24, 240) }}px;font-size:{{ $headingFontSize }}px;font-weight:{{ $outlineLevel === 1 ? 700 : ($outlineLevel <= 3 ? 600 : 500) }}"
    >{{ $title }}</{{ $headingTag }}>
    <div class="reader-content">{!! $node->content_html !!}</div>
    @foreach($node->children as $child)
        @include('admin.partials.preview-node', ['node' => $child, 'nodeIndexMap' => $nodeIndexMap])
    @endforeach
</section>
