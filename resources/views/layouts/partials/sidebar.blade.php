<div class="app-menu navbar-menu">
    <div class="navbar-brand-box">
        <a href="{{ route('dashboard') }}" class="logo logo-light">
            <span class="logo-sm"><span class="logo-text">{{ mb_substr(config('app.name'), 0, 1) }}</span></span>
            <span class="logo-lg"><span class="logo-text">{{ config('app.name') }}</span></span>
        </a>
    </div>
    <div id="scrollbar">
        <div class="container-fluid">
            <ul class="navbar-nav" id="navbar-nav">
                <li class="menu-title"><span>Menu</span></li>
                <x-nav-item route="dashboard" icon="ri-dashboard-2-line" label="Dashboard" />
                {{-- Menu induk dengan sub menu. Terbuka otomatis kalau sedang di halaman User/Role. --}}
                @canany(['users.view', 'roles.view'])
                    @php($accountActive = request()->routeIs('users.*', 'roles.*'))
                    <li class="nav-item">
                        <a class="nav-link menu-link {{ $accountActive ? 'active' : 'collapsed' }}" href="#menu-account" data-bs-toggle="collapse" role="button" aria-expanded="{{ $accountActive ? 'true' : 'false' }}" aria-controls="menu-account">
                            <i class="ri-shield-user-line"></i> <span>User &amp; Role </span>
                        </a>
                        <div class="collapse menu-dropdown {{ $accountActive ? 'show' : '' }}" id="menu-account">
                            <ul class="nav nav-sm flex-column">
                                @can('users.view')
                                    <li class="nav-item"><a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">User</a></li>
                                @endcan
                                @can('roles.view')
                                    <li class="nav-item"><a href="{{ route('roles.index') }}" class="nav-link {{ request()->routeIs('roles.*') ? 'active' : '' }}">Role</a></li>
                                @endcan
                            </ul>
                        </div>
                    </li>
                @endcanany
                @role(\App\Enums\RoleName::Admin->value)
                    <x-nav-item route="activity-logs.index" active="activity-logs.*" icon="ri-history-line" label="Activity Log" />
                @endrole
            </ul>
        </div>
    </div>
    <div class="sidebar-background"></div>
</div>
<div class="vertical-overlay"></div>
