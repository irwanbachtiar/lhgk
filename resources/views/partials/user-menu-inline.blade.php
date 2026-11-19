@if(auth()->user()?->isSuperAdmin())
    <a href="{{ route('admin.users.index') }}" class="btn btn-light btn-sm me-2">
        <i class="bi bi-people-fill"></i> Kelola User
    </a>
    <a href="{{ route('admin.login.logs') }}" class="btn btn-light btn-sm me-2">
        <i class="bi bi-clock-history"></i> Log Login
    </a>
@endif
<span class="text-white small me-2">
    <i class="bi bi-person-circle"></i> {{ auth()->user()?->name }}
    <span class="badge bg-light text-dark">{{ auth()->user()?->roleLabel() }}</span>
</span>
<form method="POST" action="{{ route('logout') }}" class="d-inline">
    @csrf
    <button type="submit" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right"></i> Logout
    </button>
</form>
