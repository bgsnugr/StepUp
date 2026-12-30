
@extends('admin.layouts.app')

@section('title', 'Manajemen Merek | StepUp')
@section('page-heading', 'Manajemen Merek')

@push('styles')
<style>
        * { box-sizing: border-box; }
        body { margin:0; background:#f8f8f8; color:#222; font-family:Arial,sans-serif; font-size:13px; }

        .sidebar {
            width:245px; height:100vh; position:fixed; top:0; left:0;
            background:white; border-right:1px solid #eaeaea;
            padding:22px 15px; display:flex; flex-direction:column;
        }

        .brand { padding:0 10px 23px; border-bottom:1px solid #eee; }
        .brand-name { font-size:25px; font-weight:800; letter-spacing:-1px; }
        .brand-name span { color:#dc3545; }
        .brand-subtitle { font-size:9px; letter-spacing:1.5px; color:#777; margin-top:3px; }

        .sidebar-label { font-size:9px; color:#999; margin:23px 10px 9px; letter-spacing:1px; }

        .sidebar-link {
            display:flex; align-items:center; gap:11px; padding:11px 10px;
            margin-bottom:4px; border-radius:5px; color:#555;
            text-decoration:none; font-size:12px;
        }

        .sidebar-link i { font-size:15px; }
        .sidebar-link.active { background:#171717; color:white; }
        .sidebar-link:not(.active):hover { background:#f2f2f2; color:#111; }

        .sidebar-bottom { margin-top:auto; }
        .logout-button {
            width:100%; display:flex; align-items:center; gap:11px;
            background:transparent; border:none; color:#555;
            padding:11px 10px; font-size:12px; text-align:left;
        }

        .sidebar-note {
            border-top:1px solid #eee; padding:14px 10px 0;
            margin-top:12px; color:#999; font-size:10px;
        }

        .main-content { margin-left:245px; min-height:100vh; }

        .topbar {
            height:65px; background:white; border-bottom:1px solid #eee;
            display:flex; justify-content:space-between; align-items:center;
            padding:0 30px;
        }

        .page-title { font-size:17px; font-weight:600; margin:0; }
        .admin-avatar {
            width:34px; height:34px; border-radius:50%; background:#171717;
            color:white; display:flex; align-items:center; justify-content:center;
            font-size:12px; font-weight:600;
        }

        .admin-name { font-size:11px; font-weight:600; }
        .admin-role { font-size:10px; color:#888; }

        .content { padding:27px 30px; }
        .heading { margin-bottom:22px; }
        .heading h2 { font-size:21px; font-weight:600; margin-bottom:5px; }
        .heading p { color:#888; font-size:11px; margin:0; }

        .panel {
            background:white; border:1px solid #ededed;
            border-radius:7px; padding:15px;
        }

        .table { font-size:12px; margin-bottom:0; }
        .table thead th {
            color:#888; font-size:11px; font-weight:500;
            border-bottom:1px solid #eee; padding:13px 10px;
        }
        .table tbody td {
            padding:15px 10px; vertical-align:middle;
            border-bottom:1px solid #eee;
        }

        .brand-icon {
            width:35px; height:35px; display:flex; align-items:center;
            justify-content:center; background:#f4f4f4;
            border-radius:5px; color:#555; font-size:15px;
        }

        .action-btn {
            width:31px; height:31px; display:inline-flex;
            align-items:center; justify-content:center;
            border:1px solid #ddd; border-radius:4px;
            background:white; color:#555; text-decoration:none;
            font-size:12px;
        }

        .action-btn:hover { background:#f5f5f5; }
        .delete-btn { color:#dc3545; }

        .footer {
            padding:20px 0 5px; color:#999; font-size:9px;
            display:flex; justify-content:space-between;
        }

        @media(max-width:768px) {
            .sidebar { width:65px; padding:15px 7px; }
            .brand { padding:5px 0 18px; text-align:center; }
            .brand-name { font-size:14px; }
            .brand-subtitle,.sidebar-label,.sidebar-link span,
            .logout-button span,.sidebar-note { display:none; }
            .sidebar-link,.logout-button { justify-content:center; padding:12px 5px; }
            .main-content { margin-left:65px; }
            .topbar { padding:0 15px; }
            .content { padding:20px 12px; }
        }
    </style>
@endpush

@section('content')

        <div class="heading d-flex justify-content-between align-items-center">
            <div>
                <h2>Daftar Merek</h2>
                <p>Kelola seluruh merek sepatu yang tersedia di StepUp.</p>
            </div>

            <a href="{{ route('admin.brands.create') }}" class="btn btn-dark btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i> Tambah Merek
            </a>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show small">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show small">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="panel">

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="8%">No.</th>
                            <th>Nama Merek</th>
                            <th width="20%">Jumlah Produk</th>
                            <th width="20%" class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($merks as $index => $merk)
                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="brand-icon">
                                            <i class="bi bi-tags"></i>
                                        </div>
                                        <strong>{{ $merk->nama_merk }}</strong>
                                    </div>
                                </td>

                                <td>{{ $merk->produk_count }} produk</td>

                                <td class="text-center">
                                    <a href="{{ route('admin.brands.edit', $merk->id_merk) }}"
                                       class="action-btn" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <form action="{{ route('admin.brands.destroy', $merk->id_merk) }}"
                                          method="POST" class="d-inline"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus merek {{ $merk->nama_merk }}?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="action-btn delete-btn" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada data merek.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="small text-muted mt-3">
                Menampilkan {{ $merks->count() }} merek.
            </div>

        </div>

        <footer class="footer">
            <span>© {{ date('Y') }} StepUp. Seluruh hak dilindungi.</span>
            <span>Administrator Workspace</span>
        </footer>

@endsection
