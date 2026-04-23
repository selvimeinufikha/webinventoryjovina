@extends('app')

@section('title', 'Transaksi dan Pembayaran')

@php
    $transaksiList = $transaksi;
@endphp

@push('styles')
<style>
    .top-bar-custom {
        background: #E9C27B;
        padding: 14px 24px;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .page-wrapper {
        padding: 22px;
    }

    .page-title {
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 18px;
    }

    .toolbar-card,
    .table-card {
        background: #fff;
        border: 1px solid #ececec;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,.05);
    }

    .toolbar-card {
        padding: 14px;
        margin-bottom: 14px;
    }

    .table-card {
        padding: 14px;
        margin-bottom: 22px;
    }

    .section-title {
        font-size: 16px;
        font-weight: 600;
        margin-bottom: 14px;
    }

    .table thead th {
        background: #E9C27B;
        font-size: 13px;
        vertical-align: middle;
        white-space: nowrap;
        text-align: center;
    }

    .table tbody td {
        font-size: 13px;
        vertical-align: middle;
    }

    .btn-jovina {
        background: #21bca4;
        color: #fff;
        border: none;
    }

    .btn-jovina:hover {
        background: #18a08c;
        color: #fff;
    }

    .mini-text {
        font-size: 12px;
        color: #777;
    }

    .breadcrumb-mini {
        font-size: 12px;
        color: #888;
    }

    .empty-box {
        padding: 30px 16px;
        text-align: center;
        color: #777;
    }

    .action-btn {
        font-size: 12px;
        padding: 4px 10px;
    }

    .compact-input {
        font-size: 13px;
        height: 42px;
    }

    .status-pill {
        border-radius: 4px;
        padding: 4px 10px;
        font-size: 11px;
        color: #fff;
        display: inline-block;
        font-weight: 600;
    }

    .status-pill.paid {
        background: #21b66f;
    }

    .status-pill.unpaid,
    .status-pill.pending {
        background: #ef5350;
    }

    .status-pill.gagal,
    .status-pill.failed {
        background: #d9534f;
    }

    .status-pill.dibatalkan {
        background: #6c757d;
    }

    .top-right-user {
        font-size: 13px;
        font-weight: 600;
    }

    .pagination .page-link {
        color: #6b4f2a;
    }

    .pagination .page-item.active .page-link {
        background-color: #E9C27B;
        border-color: #E9C27B;
        color: #000;
    }

    .auto-hide-alert {
        transition: opacity .5s ease;
    }
</style>
@endpush

@section('content')
<div class="top-bar-custom">
    <div>Jovina Inventory</div>
    <div class="top-right-user">
        <i class="fa-regular fa-circle-user me-1"></i> Dian - Admin
    </div>
</div>

<div class="page-wrapper">
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <div class="page-title">Transaksi dan Pembayaran</div>
        </div>
        <div class="breadcrumb-mini">
            <i class="fa fa-home me-1"></i> Home &gt; Dashboard
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success auto-hide-alert" id="successAlert">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger auto-hide-alert" id="errorAlert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Terjadi kesalahan:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li style="font-size:13px;">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="toolbar-card">
        <form action="{{ route('transaksi.index') }}" method="GET" id="filterForm">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <input
                        type="text"
                        name="search"
                        id="searchInput"
                        class="form-control compact-input"
                        placeholder="Cari"
                        value="{{ request('search') }}">
                </div>

                <div class="col-md-3">
                    <select name="status" id="statusFilter" class="form-select compact-input">
                        <option value="">Status</option>
                        <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ request('status') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <input
                        type="date"
                        name="tanggal"
                        id="tanggalFilter"
                        class="form-control compact-input"
                        value="{{ request('tanggal') }}">
                </div>

                <div class="col-md-3 text-end">
                    <button class="btn btn-jovina" type="button" data-bs-toggle="modal" data-bs-target="#modalTambahTransaksi">
                        <i class="fa fa-plus me-1"></i> Tambah Transaksi
                    </button>
                </div>
            </div>
        </form>
    </div>

    <div class="table-card">
        <div class="section-title">Daftar Transaksi</div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-3">
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah Unit</th>
                        <th>Total Harga</th>
                        <th>Pemasok</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksiList as $trx)
                        @php
                            $firstItem = $trx->items->first();
                            $statusPembayaran = data_get($trx, 'pembayaran.status_pembayaran');
                            $isPaid = $trx->status === 'dibayar' || $statusPembayaran === 'berhasil';

                            $labelStatus = $isPaid
                                ? 'Paid'
                                : ($statusPembayaran === 'gagal' ? 'Gagal' : ($trx->status === 'dibatalkan' ? 'Dibatalkan' : 'Unpaid'));

                            $statusClass = $isPaid
                                ? 'paid'
                                : ($statusPembayaran === 'gagal' ? 'gagal' : ($trx->status === 'dibatalkan' ? 'dibatalkan' : 'unpaid'));
                        @endphp
                        <tr>
                            <td>{{ data_get($firstItem, 'kode_barang', '-') }}</td>
                            <td>
                                {{ data_get($firstItem, 'nama_barang', '-') }}
                                @if(($trx->items->count() ?? 0) > 1)
                                    <div class="mini-text">+{{ $trx->items->count() - 1 }} produk lain</div>
                                @endif
                            </td>
                            <td>{{ $trx->items->sum('qty') }} Helai</td>
                            <td>Rp{{ number_format($trx->total_harga ?? 0, 0, ',', '.') }}</td>
                            <td>{{ data_get($firstItem, 'pemasok', '-') }}</td>
                            <td>{{ \Carbon\Carbon::parse($trx->tanggal_transaksi ?? now())->format('d/m/Y') }}</td>
                            <td class="text-center">
                                <span class="status-pill {{ $statusClass }}">{{ $labelStatus }}</span>
                            </td>
                            <td class="text-center">
                                <a href="{{ route('transaksi.show', $trx->id) }}"
                                   class="btn btn-sm btn-outline-secondary action-btn">
                                    Lihat
                                </a>

                                <form action="{{ route('transaksi.destroy', $trx->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger action-btn">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty-box">
                                Belum ada transaksi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end">
            {{ $transaksiList->links() }}
        </div>
    </div>

    <div class="table-card">
        <div class="section-title">History Pembayaran</div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jumlah Unit</th>
                        <th>Total Harga</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatPembayaran as $trx)
                        @php
                            $firstItem = $trx->items->first();
                        @endphp
                        <tr>
                            <td>{{ data_get($firstItem, 'kode_barang', '-') }}</td>
                            <td>{{ data_get($firstItem, 'nama_barang', '-') }}</td>
                            <td>{{ $trx->items->sum('qty') }} Helai</td>
                            <td>Rp{{ number_format($trx->total_harga ?? 0, 0, ',', '.') }}</td>
                            <td>{{ \Carbon\Carbon::parse(data_get($trx, 'pembayaran.tanggal_pembayaran', $trx->tanggal_transaksi ?? now()))->format('d/m/Y') }}</td>
                            <td>{{ data_get($trx, 'pembayaran.metode_pembayaran') === 'qris' ? 'QRIS' : 'Virtual Account' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-box">Belum ada history pembayaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('transaksi.modal')
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const filterForm = document.getElementById('filterForm');
        const statusFilter = document.getElementById('statusFilter');
        const tanggalFilter = document.getElementById('tanggalFilter');
        const searchInput = document.getElementById('searchInput');

        if (statusFilter) {
            statusFilter.addEventListener('change', function () {
                filterForm.submit();
            });
        }

        if (tanggalFilter) {
            tanggalFilter.addEventListener('change', function () {
                filterForm.submit();
            });
        }

        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    filterForm.submit();
                }, 600);
            });
        }

        const successAlert = document.getElementById('successAlert');
        const errorAlert = document.getElementById('errorAlert');

        [successAlert, errorAlert].forEach(function(alertEl) {
            if (alertEl) {
                setTimeout(function () {
                    alertEl.style.opacity = '0';
                    setTimeout(function () {
                        alertEl.remove();
                    }, 500);
                }, 3000);
            }
        });
    });
</script>
@endpush