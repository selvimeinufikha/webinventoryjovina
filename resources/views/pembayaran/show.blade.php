@extends('app')

@section('title', 'Pembayaran')

@php
    $statusPembayaran = data_get($transaksi, 'pembayaran.status_pembayaran');
    $isPaid = $transaksi->status === 'dibayar' || $statusPembayaran === 'berhasil';
    $snapUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js';
@endphp

@push('styles')
<style>
    .payment-page {
        background: #f3f3f3;
        min-height: 100vh;
        padding: 6px;
    }

    .payment-modal {
        width: 100%;
        max-width: 640px;
        min-height: 100vh;
        margin: 0 auto;
        background: #fff;
        position: relative;
        box-shadow: 0 4px 18px rgba(0,0,0,.08);
    }

    .payment-brand {
        text-align: center;
        padding-top: 8px;
        font-size: 15px;
        color: #b2862e;
        font-weight: 700;
    }

    .payment-close {
        position: absolute;
        right: 18px;
        top: 12px;
        font-size: 22px;
        color: #222;
        text-decoration: none;
        line-height: 1;
    }

    .payment-header {
        text-align: center;
        padding: 12px 20px 16px;
    }

    .payment-title {
        font-size: 24px;
        font-weight: 500;
        color: #222;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .payment-total {
        font-size: 13px;
        color: #444;
    }

    .payment-total strong {
        font-size: 16px;
        color: #222;
    }

    .panel-box {
        margin: 12px;
        border: 1px solid #d9d9d9;
        border-radius: 4px;
        overflow: hidden;
        background: #fff;
    }

    .panel-head {
        background: #e4bf76;
        padding: 10px 12px;
        font-size: 13px;
        font-weight: 600;
        color: #222;
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .panel-head.active {
        background: #ddb865;
    }

    .method-radio {
        width: 14px;
        height: 14px;
        border: 2px solid #222;
        border-radius: 50%;
        display: inline-block;
        position: relative;
        flex-shrink: 0;
    }

    .method-radio.active::after {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #222;
        position: absolute;
        top: 2px;
        left: 2px;
    }

    .panel-body {
        padding: 14px 12px;
        display: none;
    }

    .panel-body.active {
        display: block;
    }

    .payment-desc {
        font-size: 12px;
        color: #666;
        margin: 0 0 12px;
        line-height: 1.5;
    }

    .bank-logos {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    .bank-logo-btn {
        border: none;
        background: transparent;
        font-weight: 700;
        font-size: 15px;
        color: #1f57a8;
        padding: 0;
        cursor: pointer;
    }

    .bank-logo-btn.active {
        text-decoration: underline;
        color: #000;
    }

    .method-note {
        margin-top: 10px;
        font-size: 12px;
        color: #555;
    }

    .btn-pay {
        width: calc(100% - 24px);
        margin: 16px 12px 20px;
        border: none;
        border-radius: 6px;
        background: #1f57a8;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        padding: 12px 14px;
        cursor: pointer;
    }

    .btn-pay:disabled {
        opacity: .7;
        cursor: not-allowed;
    }

    .success-icon {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #43d36f;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin: 10px auto 12px;
    }

    .success-note {
        background: #f5e5b5;
        color: #6a5622;
        border-radius: 4px;
        padding: 8px 10px;
        font-size: 12px;
        margin-top: 10px;
        text-align: center;
    }

    .method-label-line {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 10px;
        color: #444;
        text-align: center;
    }

    .va-table {
        width: 100%;
        border-collapse: collapse;
    }

    .va-table td {
        border-top: 1px solid #ececec;
        padding: 9px 10px;
        font-size: 12px;
    }

    .badge-status {
        display: inline-block;
        padding: 4px 10px;
        font-size: 11px;
        border-radius: 999px;
        background: #f3d88f;
        color: #7a5a00;
        margin-top: 10px;
    }

    .pending-box {
        margin: 12px;
        border: 1px solid #d9d9d9;
        border-radius: 4px;
        background: #fff;
        padding: 16px;
        text-align: center;
    }

    .pending-title {
        font-size: 18px;
        font-weight: 600;
        color: #222;
        margin-bottom: 6px;
    }

    .pending-text {
        font-size: 13px;
        color: #666;
        line-height: 1.6;
    }

    .pending-actions {
        margin-top: 14px;
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn-secondary {
        display: inline-block;
        padding: 10px 14px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid #ccc;
        color: #333;
        background: #fff;
    }
</style>
@endpush

@section('content')
<div class="payment-page">
    <div class="payment-modal">
        <a href="{{ route('transaksi.index') }}" class="payment-close">✕</a>

        @if($isPaid)
            <div class="payment-brand">JOVINA</div>

            <div class="payment-header">
                <div class="payment-title" style="font-size:22px;">Pembayaran Berhasil!</div>
            </div>

            <div class="success-icon">✓</div>

            <div class="panel-box">
                <div class="panel-body active">
                    <div class="method-label-line">
                        Metode Pembayaran:
                        <strong>
                            {{ $transaksi->pembayaran?->metode_pembayaran === 'qris' ? 'QRIS' : 'Virtual Account' }}
                        </strong>
                    </div>

                    <table class="va-table">
                        <tr>
                            <td style="width:50%;">Status</td>
                            <td style="text-align:right;">Berhasil</td>
                        </tr>
                        <tr>
                            <td>Metode</td>
                            <td style="text-align:right;">
                                {{ $transaksi->pembayaran?->metode_pembayaran === 'qris' ? 'QRIS' : 'Virtual Account' }}
                            </td>
                        </tr>
                        <tr>
                            <td>Total Bayar</td>
                            <td style="text-align:right;">Rp{{ number_format($transaksi->total_harga, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td>Kode Pembayaran</td>
                            <td style="text-align:right;">{{ $transaksi->pembayaran?->kode_pembayaran ?? '-' }}</td>
                        </tr>
                    </table>

                    <div class="success-note">
                        Pembayaran Anda telah diterima.
                    </div>
                </div>
            </div>

        @elseif($statusPembayaran === 'pending')
            <div class="payment-brand">JOVINA</div>

            <div class="payment-header">
                <div class="payment-title" style="font-size:22px;">Menunggu Pembayaran</div>
                <div class="payment-total">
                    Total <strong>Rp{{ number_format($transaksi->total_harga, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div class="pending-box">
                <div class="pending-title">Transaksi Masih Pending</div>
                <div class="pending-text">
                    Selesaikan pembayaran melalui halaman Midtrans yang tadi terbuka,
                    lalu cek kembali status pembayaran kamu.
                </div>

                <div class="badge-status">Pending</div>

                <div class="pending-actions">
                    <a href="{{ route('pembayaran.status', $transaksi->id) }}" class="btn-secondary">Cek Status</a>
                    <a href="{{ route('transaksi.index') }}" class="btn-secondary">Kembali</a>
                </div>
            </div>

        @else
            <div class="payment-brand">JOVINA</div>

            <div class="payment-header">
                <div class="payment-title">Pembayaran</div>
                <div class="payment-total">
                    Total <strong>Rp{{ number_format($transaksi->total_harga, 0, ',', '.') }}</strong>
                </div>
            </div>

            <div class="panel-box">
                <div class="panel-head" id="qrisHead">
                    <span class="method-radio" id="qrisRadio"></span>
                    <span>Bayar dengan QRIS</span>
                </div>

                <div class="panel-body" id="qrisBody">
                    <p class="payment-desc">
                        Klik tombol bayar di bawah, lalu Midtrans akan menampilkan metode QRIS untuk transaksi ini.
                    </p>
                </div>
            </div>

            <div class="panel-box">
                <div class="panel-head active" id="vaHead">
                    <span class="method-radio active" id="vaRadio"></span>
                    <span>Virtual Account</span>
                </div>

                <div class="panel-body active" id="vaBody">
                    <div class="bank-logos">
                        <button type="button" class="bank-logo-btn active" data-bank="bca">BCA</button>
                        <button type="button" class="bank-logo-btn" data-bank="bni">BNI</button>
                        <button type="button" class="bank-logo-btn" data-bank="bri">BRI</button>
                        <button type="button" class="bank-logo-btn" data-bank="mandiri">Mandiri</button>
                    </div>

                    <div class="method-note" id="vaNote">
                        Metode yang dipilih: Virtual Account BCA
                    </div>
                </div>
            </div>

            <button type="button" id="pay-button" class="btn-pay">
                Bayar Sekarang
            </button>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@if(!$isPaid)
<script
    src="{{ $snapUrl }}"
    data-client-key="{{ config('midtrans.client_key') }}">
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const qrisHead = document.getElementById('qrisHead');
    const vaHead = document.getElementById('vaHead');
    const qrisBody = document.getElementById('qrisBody');
    const vaBody = document.getElementById('vaBody');
    const qrisRadio = document.getElementById('qrisRadio');
    const vaRadio = document.getElementById('vaRadio');
    const bankButtons = document.querySelectorAll('.bank-logo-btn');
    const vaNote = document.getElementById('vaNote');
    const payButton = document.getElementById('pay-button');

    let selectedMethod = 'virtual_account';
    let selectedBank = 'bca';

    function formatBankLabel(bank) {
        if (bank === 'bca') return 'BCA';
        if (bank === 'bni') return 'BNI';
        if (bank === 'bri') return 'BRI';
        if (bank === 'mandiri') return 'Mandiri';
        return (bank || '').toUpperCase();
    }

    function resetPayButton() {
        if (!payButton) return;
        payButton.disabled = false;
        payButton.textContent = 'Bayar Sekarang';
    }

    function showQrisSection() {
        selectedMethod = 'qris';

        if (qrisBody) qrisBody.classList.add('active');
        if (vaBody) vaBody.classList.remove('active');

        if (qrisHead) qrisHead.classList.add('active');
        if (vaHead) vaHead.classList.remove('active');

        if (qrisRadio) qrisRadio.classList.add('active');
        if (vaRadio) vaRadio.classList.remove('active');
    }

    function showVaSection() {
        selectedMethod = 'virtual_account';

        if (qrisBody) qrisBody.classList.remove('active');
        if (vaBody) vaBody.classList.add('active');

        if (qrisHead) qrisHead.classList.remove('active');
        if (vaHead) vaHead.classList.add('active');

        if (qrisRadio) qrisRadio.classList.remove('active');
        if (vaRadio) vaRadio.classList.add('active');
    }

    function setBank(bank) {
        selectedBank = bank;
        showVaSection();

        const label = formatBankLabel(bank);
        if (vaNote) {
            vaNote.textContent = 'Metode yang dipilih: Virtual Account ' + label;
        }

        bankButtons.forEach(function (btn) {
            btn.classList.toggle('active', btn.dataset.bank === bank);
        });
    }

    async function startPayment() {
        if (!payButton) return;

        if (typeof window.snap === 'undefined') {
            alert('Snap.js Midtrans gagal dimuat. Coba refresh halaman.');
            return;
        }

        payButton.disabled = true;
        payButton.textContent = 'Memproses...';

        try {
            const response = await fetch("{{ route('pembayaran.store') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    transaksi_id: {{ $transaksi->id }},
                    metode_pembayaran: selectedMethod,
                    bank: selectedMethod === 'virtual_account' ? selectedBank : null,
                    keterangan: selectedMethod === 'qris'
                        ? 'Pembayaran via QRIS'
                        : 'Pembayaran VA Bank ' + formatBankLabel(selectedBank)
                })
            });

            let data = {};
            const contentType = response.headers.get('content-type') || '';

            if (contentType.includes('application/json')) {
                data = await response.json();
            } else {
                const text = await response.text();
                throw new Error(text || 'Response server tidak valid.');
            }

            if (data.debug && data.data) {
                alert(JSON.stringify(data.data, null, 2));
                resetPayButton();
                return;
            }

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Gagal membuat transaksi Midtrans');
            }

            if (!data.token) {
                throw new Error('Snap token tidak ditemukan.');
            }

            window.snap.pay(data.token, {
                onSuccess: function () {
                    window.location.href = "{{ route('pembayaran.status', $transaksi->id) }}";
                },
                onPending: function () {
                    window.location.href = "{{ route('pembayaran.status', $transaksi->id) }}";
                },
                onError: function (result) {
                    console.error('Midtrans onError:', result);
                    alert('Pembayaran gagal');
                    resetPayButton();
                },
                onClose: function () {
                    resetPayButton();
                }
            });
        } catch (error) {
            console.error('Payment error:', error);
            alert(error.message || 'Terjadi kesalahan saat memproses pembayaran');
            resetPayButton();
        }
    }

    if (qrisHead) {
        qrisHead.addEventListener('click', showQrisSection);
    }

    if (vaHead) {
        vaHead.addEventListener('click', showVaSection);
    }

    bankButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            setBank(this.dataset.bank);
        });
    });

    if (payButton) {
        payButton.addEventListener('click', startPayment);
    }

    setBank('bca');
});
</script>
@endif
@endpush