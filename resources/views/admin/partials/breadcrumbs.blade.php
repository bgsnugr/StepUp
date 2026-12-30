@if(request()->routeIs('admin.brands.*', 'admin.stocks.*'))
    <div class="admin-back-navigation">
        <a
            href="{{ route('admin.products.index') }}"
            class="admin-back-button"
            title="Kembali"
            aria-label="Kembali"
        >
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span class="visually-hidden">Kembali</span>
        </a>
    </div>
@endif
