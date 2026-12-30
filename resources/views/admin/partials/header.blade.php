@php
    $admin = Auth::guard('admin')->user();
    $searchAction = request()->routeIs('admin.orders.*', 'admin.shipping.*')
        ? route('admin.orders.index')
        : route('admin.products.index');
@endphp

<header class="admin-header">
    <h1 class="admin-header__title">@yield('page-heading', 'Dashboard')</h1>

    <form
        class="admin-header__search"
        action="{{ $searchAction }}"
        method="GET"
        role="search"
        aria-label="Pencarian {{ request()->routeIs('admin.orders.*', 'admin.shipping.*') ? 'pesanan' : 'produk' }}"
    >
        <i class="bi bi-search" aria-hidden="true"></i>
        <input
            type="search"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari produk atau pesanan..."
            aria-label="Cari produk atau pesanan"
        >
    </form>

    <div class="admin-header__actions">
        <span class="admin-header__notification" role="img" aria-label="Notifikasi" title="Notifikasi">
            <i class="bi bi-bell" aria-hidden="true"></i>
        </span>

        <div class="dropdown">
            <button
                class="admin-header__profile dropdown-toggle"
                id="adminProfileDropdown"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Menu administrator"
            >
                <span class="admin-header__avatar" aria-hidden="true">
                    {{ strtoupper(substr($admin->nama_admin ?? 'A', 0, 1)) }}
                </span>
                <span class="admin-header__identity">
                    <strong>{{ $admin->nama_admin ?? 'Administrator' }}</strong>
                    <small>Administrator</small>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="adminProfileDropdown">
                <li>
                    <span class="dropdown-item-text">
                        <strong class="d-block">{{ $admin->nama_admin ?? 'Administrator' }}</strong>
                        <small class="text-muted">Administrator</small>
                    </span>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger">
                            <i class="bi bi-box-arrow-left me-2" aria-hidden="true"></i> Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
