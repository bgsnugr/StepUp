
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Admin - StepUp</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            color: #171717;
            background: #fff;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* HEADER */
        .main-header {
            border-bottom: 1px solid #dedede;
        }

        .header-top {
            min-height: 48px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .brand {
            font-size: 18px;
            font-weight: 700;
            color: #111;
            text-decoration: none;
        }

        .search-box {
            flex: 1;
            max-width: 550px;
        }

        .search-box input {
            width: 100%;
            height: 32px;
            padding: 0 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 11px;
            background: #f8f8f8;
        }

        .header-links {
            display: flex;
            gap: 18px;
            white-space: nowrap;
        }

        .header-links a {
            color: #333;
            text-decoration: none;
            font-size: 11px;
        }

        .header-nav {
            height: 27px;
            border-top: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .header-nav a {
            font-size: 11px;
            color: #333;
            text-decoration: none;
        }

        /* LOGIN CONTENT */
        .login-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 55px 20px;
        }

        .login-card {
            width: 100%;
            max-width: 340px;
            border: 1px solid #dedede;
            border-radius: 4px;
            padding: 25px 22px 22px;
            background: #fff;
        }

        .login-title {
            font-size: 20px;
            font-weight: 600;
            text-align: center;
            margin-bottom: 5px;
        }

        .login-subtitle {
            font-size: 11px;
            color: #888;
            text-align: center;
            margin-bottom: 25px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-control {
            height: 36px;
            border-radius: 3px;
            border: 1px solid #d8d8d8;
            font-size: 12px;
            box-shadow: none !important;
        }

        .form-control:focus {
            border-color: #777;
        }

        .btn-login {
            width: 100%;
            height: 38px;
            border: none;
            border-radius: 3px;
            background: #111;
            color: white;
            font-size: 12px;
            font-weight: 600;
            margin-top: 5px;
        }

        .btn-login:hover {
            background: #333;
            color: white;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
            color: #555;
            text-decoration: none;
        }

        .back-link:hover {
            color: #000;
            text-decoration: underline;
        }

        /* FOOTER */
        .main-footer {
            background: #f5f5f5;
            padding: 35px 0 15px;
            margin-top: auto;
        }

        .footer-title {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .footer-heading {
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .footer-text,
        .footer-links a,
        .footer-links span {
            font-size: 10px;
            color: #777;
            line-height: 1.8;
        }

        .footer-links a,
        .footer-links span {
            display: block;
            text-decoration: none;
        }

        .footer-links a:hover {
            color: #111;
        }

        .footer-bottom {
            border-top: 1px solid #ccc;
            margin-top: 22px;
            padding-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            color: #888;
        }

        @media (max-width: 576px) {
            .header-top {
                flex-wrap: wrap;
                padding: 12px 0;
            }

            .search-box {
                order: 3;
                flex-basis: 100%;
                max-width: none;
            }

            .header-links {
                gap: 10px;
            }

            .login-card {
                max-width: 100%;
            }

            .main-footer {
                padding-top: 25px;
            }

            .footer-bottom {
                flex-direction: column;
                gap: 8px;
            }
        }
    </style>
    <link href="{{ asset('css/admin-typography.css') }}" rel="stylesheet">
</head>

<body class="admin-login-page">

    <!-- HEADER -->
    <header class="main-header">

        <div class="container">
            <div class="header-top">

                <a href="{{ route('home') }}" class="brand">
                    StepUp
                </a>

                <div class="search-box">
                    <input type="text"
                           placeholder="Cari sepatu, merek, atau kategori..."
                           disabled>
                </div>

                <div class="header-links">
                    <a href="{{ route('cart.index') }}">Keranjang</a>
                    <a href="{{ route('login') }}">Akun Saya</a>
                </div>

            </div>
        </div>

        <div class="border-top">
            <div class="container">
                <nav class="header-nav">
                    <a href="{{ route('home') }}">Home</a>
                    <a href="{{ route('products.index') }}">Produk</a>
                </nav>
            </div>
        </div>

    </header>


    <!-- LOGIN -->
    <main class="login-section">

        <div class="login-card">

            <h1 class="login-title">
                Login Administrator
            </h1>

            <p class="login-subtitle">
                Masuk untuk mengelola toko StepUp.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2 small">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger py-2 small">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 small">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('admin.login.process') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        class="form-control"
                        placeholder="Masukkan email admin"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        class="form-control"
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn-login">
                    Login
                </button>

            </form>

            <a href="{{ route('home') }}" class="back-link">
                Kembali ke halaman StepUp
            </a>

        </div>

    </main>


    <!-- FOOTER -->
    <footer class="main-footer">

        <div class="container">

            <div class="row g-4">

                <div class="col-md-4">
                    <h5 class="footer-title">StepUp</h5>

                    <p class="footer-text">
                        Sepatu pilihan untuk setiap langkah.
                        Temukan gaya dan kenyamanan yang sesuai
                        dengan kebutuhanmu.
                    </p>

                    <p class="footer-text">
                        hello@stepup.id
                    </p>
                </div>

                <div class="col-md-3">
                    <h6 class="footer-heading">Tautan Cepat</h6>

                    <div class="footer-links">
                        <a href="{{ route('home') }}">Home</a>
                        <a href="{{ route('products.index') }}">Semua Produk</a>
                        <a href="{{ route('products.index') }}">Kategori Sepatu</a>
                        <a href="{{ route('products.index') }}">New Arrivals</a>
                    </div>
                </div>

                <div class="col-md-3">
                    <h6 class="footer-heading">Layanan Pelanggan</h6>

                    <div class="footer-links">
                        <span>Hubungi Kami</span>
                        <span>Panduan Ukuran</span>
                        <span>Pengiriman & Pengembalian</span>
                    </div>
                </div>

                <div class="col-md-2">
                    <h6 class="footer-heading">Informasi</h6>

                    <div class="footer-links">
                        <span>Tentang StepUp</span>
                        <span>Syarat & Ketentuan</span>
                        <span>Kebijakan Privasi</span>
                    </div>
                </div>

            </div>

            <div class="footer-bottom">
                <span>© 2026 StepUp. Seluruh hak dilindungi.</span>
                <span>Indonesia / IDR</span>
            </div>

        </div>

    </footer>

</body>
</html>
