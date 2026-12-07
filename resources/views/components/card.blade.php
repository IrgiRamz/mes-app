@props(['title' => null])
<div {{ $attributes->class('card') }}>
    @if ($title || isset($actions))
        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <h5 class="card-title mb-0">{{ $title }}</h5>
            @isset($actions)
                <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="card-body">{{ $slot }}</div>
</div>
