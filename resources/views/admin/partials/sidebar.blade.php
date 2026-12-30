<button
    class="btn btn-dark admin-sidebar-toggle d-lg-none"
    type="button"
    data-bs-toggle="offcanvas"
    data-bs-target="#adminSidebar"
    aria-controls="adminSidebar"
    aria-label="Buka menu admin"
>
    <i class="bi bi-list"></i>
</button>

<aside
    class="offcanvas-lg offcanvas-start admin-sidebar"
    tabindex="-1"
    id="adminSidebar"
    aria-label="Navigasi admin"
>
    <div class="admin-sidebar__body offcanvas-body">
        <button
            type="button"
            class="btn-close d-lg-none align-self-end mb-3"
            data-bs-dismiss="offcanvas"
            data-bs-target="#adminSidebar"
            aria-controls="adminSidebar"
            aria-label="Tutup menu admin"
        ></button>

        <div class="admin-sidebar__brand">
            <div class="admin-sidebar__logo">StepUp</div>
            <div class="admin-sidebar__subtitle">ADMIN WORKSPACE</div>
        </div>

        <div class="admin-sidebar__group-label">OPERASIONAL</div>

        <nav class="admin-sidebar__nav" aria-label="Operasional">
            <a
                href="{{ route('admin.dashboard') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif
            >
                <i class="bi bi-grid"></i><span>Dashboard</span>
            </a>
            <a
                href="{{ route('admin.products.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.products.*', 'admin.brands.*', 'admin.stocks.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.products.*', 'admin.brands.*', 'admin.stocks.*')) aria-current="page" @endif
            >
                <i class="bi bi-box-seam"></i><span>Manajemen Produk</span>
            </a>
            <a
                href="{{ route('admin.orders.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.orders.*')) aria-current="page" @endif
            >
                <i class="bi bi-cart"></i><span>Manajemen Pesanan</span>
            </a>
            <a
                href="{{ route('admin.shipping.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.shipping.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.shipping.*')) aria-current="page" @endif
            >
                <i class="bi bi-truck"></i><span>Manajemen Pengiriman</span>
            </a>
            <a
                href="{{ route('admin.homepage.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.homepage.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.homepage.*')) aria-current="page" @endif
            >
                <i class="bi bi-house-gear"></i><span>Manajemen Konten Beranda</span>
            </a>
        </nav>

        <div class="admin-sidebar__group-label">LAPORAN</div>

        <nav class="admin-sidebar__nav" aria-label="Laporan">
            <a
                href="{{ route('admin.sales-report.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.sales-report.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.sales-report.*')) aria-current="page" @endif
            >
                <i class="bi bi-graph-up-arrow"></i><span>Laporan Penjualan</span>
            </a>
            <a
                href="{{ route('admin.payment-report.index') }}"
                class="admin-sidebar__link {{ request()->routeIs('admin.payment-report.*') ? 'is-active' : '' }}"
                @if(request()->routeIs('admin.payment-report.*')) aria-current="page" @endif
            >
                <i class="bi bi-credit-card-2-front"></i><span>Laporan Payment Gateway</span>
            </a>
        </nav>

        <div class="admin-sidebar__footer">
            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="admin-sidebar__logout">
                    <i class="bi bi-box-arrow-left"></i><span>Logout</span>
                </button>
            </form>
            <div class="admin-sidebar__note">Khusus administrator StepUp.</div>
        </div>
    </div>
</aside>
