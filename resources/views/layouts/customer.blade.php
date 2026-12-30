<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'StepUp - Shoe Store')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            color: #171717;
            background: #fff;
        }

        .stepup-navbar {
            border-bottom: 1px solid #e8e8e6;
            background: #fff;
        }

        .stepup-navbar__main {
            display: grid;
            grid-template-columns: auto minmax(280px, 1fr) auto auto;
            align-items: center;
            gap: 24px;
            padding: 16px 0;
        }

        .stepup-navbar__brand {
            color: #171717;
            font-size: 27px;
            font-weight: 700;
            letter-spacing: -0.06em;
            text-decoration: none;
        }

        .stepup-navbar__search {
            display: flex;
            align-items: center;
            min-width: 0;
            height: 42px;
            overflow: hidden;
            border: 1px solid #e5e5e3;
            border-radius: 4px;
            background: #f7f7f6;
        }

        .stepup-navbar__search:focus-within {
            border-color: #b5b5b2;
        }

        .stepup-navbar__search input {
            width: 100%;
            min-width: 0;
            height: 100%;
            padding: 0 13px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #292929;
            font: inherit;
            font-size: 13px;
        }

        .stepup-navbar__search input::placeholder {
            color: #777;
        }

        .stepup-navbar__search button {
            display: inline-flex;
            width: 42px;
            height: 100%;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            padding: 0;
            border: 0;
            background: transparent;
            color: #555;
            cursor: pointer;
        }

        .stepup-navbar__search button:hover,
        .stepup-navbar__search button:focus-visible {
            color: #171717;
        }

        .stepup-navbar__navigation {
            display: flex;
            min-height: 48px;
            align-items: center;
            gap: 30px;
            border-top: 1px solid #f0f0ee;
        }

        .stepup-navbar__navigation a {
            position: relative;
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            color: #555;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
        }

        .stepup-navbar__navigation a:hover,
        .stepup-navbar__navigation a[aria-current="page"] {
            color: #171717;
        }

        .stepup-navbar__navigation a[aria-current="page"]::after {
            position: absolute;
            right: 0;
            bottom: 0;
            left: 0;
            height: 2px;
            background: #171717;
            content: "";
        }

        .stepup-navbar__cart {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #292929;
            font-size: 13px;
            white-space: nowrap;
            text-decoration: none;
        }

        .stepup-navbar__cart:hover,
        .stepup-navbar__cart:focus-visible {
            color: #777;
        }

        .stepup-navbar__account {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 0;
            border: 0;
            background: transparent;
            color: #292929;
            font-size: 13px;
            white-space: nowrap;
        }

        .stepup-navbar__account:hover,
        .stepup-navbar__account:focus {
            color: #777;
        }

        .stepup-navbar__account-link {
            color: #292929;
            font-size: 13px;
            text-decoration: none;
            white-space: nowrap;
        }

        .stepup-navbar__account-link:hover,
        .stepup-navbar__account-link:focus-visible {
            color: #777;
        }

        .stepup-footer {
            margin-top: 78px;
            background: #f5f5f4;
        }

        .stepup-footer__brand {
            color: #171717;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.05em;
        }

        .stepup-footer__heading {
            margin-bottom: 16px;
            color: #171717;
            font-size: 13px;
            font-weight: 600;
        }

        .stepup-footer__copy,
        .stepup-footer__list a,
        .stepup-footer__list span {
            color: #666;
            font-size: 12px;
            line-height: 1.8;
        }

        .stepup-footer__list {
            display: grid;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .stepup-footer__list a {
            text-decoration: none;
        }

        .stepup-footer__list a:hover {
            color: #171717;
        }

        .stepup-footer__bottom {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 10px;
            color: #777;
            font-size: 11px;
        }

        @media (max-width: 767.98px) {
            .stepup-navbar__main {
                grid-template-columns: minmax(0, 1fr) auto auto;
                column-gap: 14px;
                row-gap: 12px;
                padding: 14px 0;
            }

            .stepup-navbar__search {
                grid-column: 1 / -1;
                grid-row: 2;
            }

            .stepup-navbar__navigation {
                min-height: 44px;
                gap: 26px;
            }

            .stepup-navbar__navigation a {
                min-height: 44px;
            }

            .stepup-navbar__cart,
            .stepup-navbar__account,
            .stepup-navbar__account-link {
                font-size: 12px;
            }
        }

        @media (max-width: 575.98px) {
            .stepup-navbar__main {
                column-gap: 10px;
            }

            .stepup-navbar__brand {
                font-size: 24px;
            }

            .stepup-footer {
                margin-top: 54px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <header class="stepup-navbar">
        <div class="container">
            <div class="stepup-navbar__main">
                <a href="{{ route('home') }}" class="stepup-navbar__brand">StepUp</a>

                <form
                    class="stepup-navbar__search"
                    action="{{ route('products.index') }}"
                    method="GET"
                    role="search"
                    aria-label="Pencarian produk"
                >
                    <label class="visually-hidden" for="store-search">Cari produk</label>
                    <input
                        id="store-search"
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Cari sepatu, merek, atau kategori..."
                    >
                    <button type="submit" aria-label="Cari produk">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>

                <a href="{{ route('cart.index') }}" class="stepup-navbar__cart">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span>Keranjang</span>
                </a>

                @auth
                    <div class="dropdown">
                        <button
                            class="dropdown-toggle stepup-navbar__account"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="Menu Akun Saya"
                        >
                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                            <span>Akun Saya</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <span class="dropdown-item-text">
                                    <strong>{{ Auth::user()->nama }}</strong>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="{{ route('account') }}">
                                    <i class="bi bi-person me-2" aria-hidden="true"></i>Profil Saya
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('account.orders') }}">
                                    <i class="bi bi-receipt me-2" aria-hidden="true"></i>Riwayat Pesanan
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="stepup-navbar__account-link">
                        <i class="bi bi-person-circle me-1" aria-hidden="true"></i>
                        Akun Saya
                    </a>
                @endauth
            </div>

            <nav class="stepup-navbar__navigation" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>
                    Home
                </a>
                <a href="{{ route('products.index') }}" @if(request()->routeIs('products.*')) aria-current="page" @endif>
                    Produk
                </a>
            </nav>
        </div>
    </header>

    @yield('content')

    <footer class="stepup-footer">
        <div class="container py-5">
            <div class="row g-4 g-lg-5">
                <div class="col-12 col-sm-6 col-lg-3">
                    <a href="{{ route('home') }}" class="stepup-footer__brand text-decoration-none">StepUp</a>
                    <p class="stepup-footer__copy mt-3 mb-3">
                        Sepatu pilihan untuk setiap langkah. Temukan gaya dan kenyamanan yang sesuai dengan kebutuhanmu.
                    </p>
                    <a class="stepup-footer__copy text-decoration-none" href="mailto:hello@stepup.id">
                        hello@stepup.id
                    </a>
                </div>

                <div class="col-6 col-lg-3">
                    <h2 class="stepup-footer__heading">Tautan Navigasi</h2>
                    <ul class="stepup-footer__list">
                        <li><a href="{{ route('home') }}">Home</a></li>
                        <li><a href="{{ route('products.index') }}">Semua Produk</a></li>
                        <li><a href="{{ route('cart.index') }}">Keranjang</a></li>
                        <li>
                            <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">
                                Riwayat Pesanan
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <h2 class="stepup-footer__heading">Layanan Pelanggan</h2>
                    <ul class="stepup-footer__list">
                        <li><a href="mailto:hello@stepup.id">Hubungi Kami</a></li>
                        <li>
                            <a href="{{ auth()->check() ? route('account') : route('login') }}">
                                Akun Saya
                            </a>
                        </li>
                        <li>
                            <a href="{{ auth()->check() ? route('account.orders') : route('login') }}">
                                Bantuan Pesanan
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="col-6 col-lg-3">
                    <h2 class="stepup-footer__heading">Informasi &amp; Kebijakan</h2>
                    <ul class="stepup-footer__list">
                        <li><span>Tentang StepUp</span></li>
                        <li><span>Syarat &amp; Ketentuan</span></li>
                        <li><span>Kebijakan Privasi</span></li>
                        <li><span>Pengiriman &amp; Pengembalian</span></li>
                    </ul>
                </div>
            </div>

            <hr class="my-4">
            <div class="stepup-footer__bottom">
                <span>© {{ now()->year }} StepUp. Seluruh hak dilindungi.</span>
                <span>Indonesia / IDR</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
