@extends('app')

@section('title', 'Permintaan Restok Barang')

@push('styles')
<style>
    .restok-page {
        padding: 28px 36px;
        background: #f7f7f7;
        min-height: 100vh;
    }

    .restok-wrapper {
        max-width: 980px;
        margin: 0 auto;
        background: #fff;
        border-radius: 10px;
        padding: 26px 28px;
        box-shadow: 0 2px 10px rgba(0,0,0,.06);
    }

    .restok-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        margin-bottom: 18px;
    }

    .restok-back {
        text-decoration: none;
        color: #222;
        font-size: 22px;
        line-height: 1;
    }

    .restok-title-wrap {
        text-align: center;
        flex: 1;
    }

    .restok-title {
        font-size: 26px;
        font-weight: 500;
        margin-bottom: 2px;
    }

    .restok-subtitle {
        font-size: 14px;
        color: #555;
    }

    .section-title {
        font-size: 18px;
        font-weight: 500;
        margin: 18px 0 10px;
    }

    .table-restok {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
    }

    .table-restok th,
    .table-restok td {
        border: 1px solid #e5e5e5;
        padding: 10px 12px;
        font-size: 13px;
    }

    .table-restok th {
        background: #e6c078;
        font-weight: 600;
        text-align: left;
    }

    .summary-box {
        width: 220px;
        border: 1px solid #d9d9d9;
        border-radius: 4px;
        padding: 0;
        overflow: hidden;
        margin-top: 8px;
        background: #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,.05);
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 12px;
        font-size: 14px;
        border-bottom: 1px solid #ececec;
    }

    .summary-row strong {
        font-size: 16px;
    }

    .btn-lanjut-bayar {
        width: calc(100% - 24px);
        margin: 0 12px 12px;
        background: #e6c078;
        color: #222;
        border: none;
        border-radius: 4px;
        padding: 10px 14px;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        display: inline-block;
        text-align: center;
    }

    .btn-lanjut-bayar:hover {
        background: #d8b164;
        color: #222;
    }
</style>
@endpush

@section('content')
<div class="restok-page">
    <div class="restok-wrapper">
        <div class="restok-top">
            <a href="{{ route('transaksi.index') }}" class="restok-back">←</a>

            <div class="restok-title-wrap">
                <div class="restok-title">Permintaan Restok Barang</div>
                <div class="restok-subtitle">Konfirmasi &amp; Pembayaran</div>
            </div>

            <div style="width:24px;"></div>
        </div>

        <div class="section-title">Detail Transaksi</div>

        <table class="table-restok">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Jumlah Unit</th>
                    <th>Total Harga</th>
                    <th>Pemasok</th>
                    <th>Tanggal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transaksi->items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->kode_barang }}</td>
                        <td>{{ $item->nama_barang }}</td>
                        <td>{{ $item->qty }} {{ str_contains(strtolower($item->nama_barang), 'ring') ? 'botol 260 pcs' : 'Helai' }}</td>
                        <td>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        <td>{{ $item->pemasok }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->tanggal_transaksi)->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="section-title">Ringkasan Pembayaran</div>

        <div class="summary-box">
            <div class="summary-row">
                <span>Total Biaya:</span>
                <strong>Rp{{ number_format($transaksi->total_harga, 0, ',', '.') }}</strong>
            </div>

            <a href="{{ route('pembayaran.show', $transaksi->id) }}" class="btn-lanjut-bayar">
                Lanjut ke Pembayaran
            </a>
        </div>
    </div>
</div>
@endsection