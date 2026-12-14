@php($indexNumber = $nodeIndexMap[$node->id] ?? '')
@php($nextChildNumber = $node->depth === 1
    ? (string) ($node->children->count() + 1)
    : (($indexNumber !== '' ? $indexNumber.'.' : '').($node->children->count() + 1)))
@php($nextKind = match (true) {
    $node->depth === 1 => 'Topic',
    $node->depth === 2 => 'Sub-topic',
    default => 'Sub-topic',
})
@php($nodeHeading = $node->depth === 1
    ? 'Chapter '.$indexNumber.': '.$node->title
    : ($indexNumber !== '' ? $indexNumber.'. ' : '').$node->title)
@php($currentTrail = trim(($trailPrefix ?? '') !== '' ? $trailPrefix.' › '.$nodeHeading : $nodeHeading))
@php($indent = $node->depth > 1 ? str_repeat('  ', min(max(0, $node->depth - 1), 6)).'↳ ' : '')
@php($label = $indent.$nodeHeading.' → adds '.$nextKind.' '.$nextChildNumber)
<option value="{{ $node->id }}" data-depth="{{ $node->depth }}" data-trail="{{ $currentTrail }}" data-next="{{ $nextKind }} {{ $nextChildNumber }}" @selected((string) old('parent_id', request()->query('parent_id')) === (string) $node->id)>{{ $label }}</option>
@foreach($node->children as $child)
    @include('admin.partials.parent-option', [
        'node' => $child,
        'nodeIndexMap' => $nodeIndexMap,
        'trailPrefix' => $currentTrail,
    ])
@endforeach
