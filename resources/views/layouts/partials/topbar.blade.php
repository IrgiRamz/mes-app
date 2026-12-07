<header id="page-topbar">
    <div class="layout-width">
        <div class="navbar-header">
            <div class="d-flex">
                <button type="button" class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger" id="topnav-hamburger-icon" aria-label="Menu">
                    <span class="hamburger-icon"><span></span><span></span><span></span></span>
                </button>
            </div>
            <div class="d-flex align-items-center">
                <button type="button" class="btn btn-icon btn-topbar btn-ghost-secondary rounded-circle" id="theme-toggle" title="Ganti mode terang/gelap" aria-label="Ganti mode terang/gelap">
                    <i class="ri-moon-line fs-22"></i>
                </button>
                <div class="dropdown ms-sm-3 header-item topbar-user">
                    <button type="button" class="btn" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="d-flex align-items-center">
                            <span class="avatar-xs"><span class="avatar-title rounded-circle bg-primary">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></span>
                            <span class="text-start ms-xl-2">
                                <span class="d-none d-xl-inline-block ms-1 fw-medium">{{ auth()->user()->name }}</span>
                                <span class="d-none d-xl-block ms-1 fs-12 text-muted">{{ auth()->user()->getRoleNames()->implode(', ') ?: 'Tanpa role' }}</span>
                            </span>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="ri-account-circle-line me-1"></i> Profil</a>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}" id="logout-form">
                            @csrf
                            <button type="submit" class="dropdown-item"><i class="ri-logout-box-r-line me-1"></i> Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
