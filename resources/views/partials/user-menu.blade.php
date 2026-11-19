<nav class="navbar navbar-dark mb-4">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1"><i class="bi {{ $icon ?? 'bi-speedometer2' }}"></i> {{ $title ?? '' }}</span>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm">
                <i class="bi bi-graph-up-arrow"></i> Dashboard LHGK
            </a>
            @if(auth()->user()?->isSuperAdmin())
                <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-people-fill"></i> Kelola User
                </a>
                <a href="{{ route('admin.login.logs') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-clock-history"></i> Log Login
                </a>
            @endif
            <span class="text-white small">
                <i class="bi bi-person-circle"></i> {{ auth()->user()?->name }}
                <span class="badge bg-light text-dark ms-1">{{ auth()->user()?->roleLabel() }}</span>
            </span>
            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </button>
            </form>
        </div>
    </div>
</nav>
