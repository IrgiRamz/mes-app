@foreach (['success', 'error'] as $type)
    @if (session($type))
        <div data-flash="{{ $type }}" data-message="{{ session($type) }}" hidden></div>
    @endif
@endforeach
