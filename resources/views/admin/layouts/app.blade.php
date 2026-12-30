<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin StepUp')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin-sidebar.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin-layout.css') }}" rel="stylesheet">

    @stack('styles')
    <link href="{{ asset('css/admin-typography.css') }}" rel="stylesheet">
</head>

<body class="admin-shell-body">

    @include('admin.partials.sidebar')

    <div class="main-content admin-main-content">
        @include('admin.partials.header')
        <main class="admin-page-content">
            @include('admin.partials.breadcrumbs')
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>