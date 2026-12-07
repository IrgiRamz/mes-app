@props(['route', 'icon', 'label', 'active' => null])
<li class="nav-item">
    <a class="nav-link menu-link @if (request()->routeIs($active ?? $route)) active @endif" href="{{ route($route) }}">
        <i class="{{ $icon }}"></i> <span>{{ $label }}</span>
    </a>
</li>
