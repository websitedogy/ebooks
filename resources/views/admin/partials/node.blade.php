@include('admin.partials.node-row', ['node' => $node, 'nodeIndexMap' => $nodeIndexMap])
@foreach($node->children as $child)
    @include('admin.partials.node', ['node' => $child, 'nodeIndexMap' => $nodeIndexMap])
@endforeach
