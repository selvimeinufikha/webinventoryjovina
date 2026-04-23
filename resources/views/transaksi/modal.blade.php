@php
    $daftarBarang = $barang ?? collect();
    $daftarGudang = $daftarBarang->pluck('gudang.nama')->filter()->unique()->values();
@endphp

<div class="modal fade" id="modalTambahTransaksi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form action="{{ route('transaksi.store') }}" method="POST" id="formTambahTransaksi">
                @csrf
                <div class="modal-body">
                    <div id="produk-wrapper">
                        <div class="produk-item border rounded p-3 mb-3">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Kode Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="kode_barang[]" placeholder="Kode barang" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="nama_barang[]" placeholder="Nama barang" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Gudang <span class="text-danger">*</span></label>
                                    <select class="form-select" name="gudang[]" required>
                                        <option value="">-- Pilih Gudang --</option>
                                        @foreach($daftarGudang as $gudang)
                                            <option value="{{ $gudang }}">{{ $gudang }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Jumlah Unit <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control item-qty" name="qty[]" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Harga per helai <span class="text-danger">*</span></label>
                                    <input type="number" min="0" class="form-control item-harga" name="harga[]" required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Pemasok <span class="text-danger">*</span></label>
                                    <select class="form-select" name="pemasok[]" required>
                                        <option value="">-- Pilih Pemasok --</option>
                                        <option value="Pemasok 1">Pemasok 1</option>
                                        <option value="Pemasok 2">Pemasok 2</option>
                                        <option value="Pemasok 3">Pemasok 3</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" name="tanggal_transaksi[]" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Subtotal</label>
                                    <input type="text" class="form-control subtotal-display" placeholder="Rp0" readonly>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Note</label>
                                    <textarea class="form-control" name="catatan[]" rows="2" placeholder="Catatan transaksi"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-warning" id="btnTambahProduk">
                        <i class="fa fa-plus me-1"></i> Tambahkan Produk Lain
                    </button>

                    <div class="mt-3">
                        <strong>Total: <span id="grandTotalText">Rp0</span></strong>
                    </div>

                    <input type="hidden" name="redirect_mode" id="redirectMode" value="simpan">
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-success" onclick="document.getElementById('redirectMode').value='simpan'">
                        Simpan
                    </button>
                    <button type="submit" class="btn btn-warning text-white" onclick="document.getElementById('redirectMode').value='bayar'">
                        Lanjut
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="produk-template">
    <div class="produk-item border rounded p-3 mb-3 position-relative">
        <button type="button" class="btn btn-sm btn-outline-danger position-absolute top-0 end-0 m-2 btn-hapus-item">
            <i class="fa fa-times"></i>
        </button>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Kode Barang <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="kode_barang[]" placeholder="Kode barang" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="nama_barang[]" placeholder="Nama barang" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Gudang <span class="text-danger">*</span></label>
                <select class="form-select" name="gudang[]" required>
                    <option value="">-- Pilih Gudang --</option>
                    @foreach($daftarGudang as $gudang)
                        <option value="{{ $gudang }}">{{ $gudang }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Jumlah Unit <span class="text-danger">*</span></label>
                <input type="number" min="1" class="form-control item-qty" name="qty[]" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Harga per helai <span class="text-danger">*</span></label>
                <input type="number" min="0" class="form-control item-harga" name="harga[]" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Pemasok <span class="text-danger">*</span></label>
                <select class="form-select" name="pemasok[]" required>
                    <option value="">-- Pilih Pemasok --</option>
                    <option value="Pemasok 1">Pemasok 1</option>
                    <option value="Pemasok 2">Pemasok 2</option>
                    <option value="Pemasok 3">Pemasok 3</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                <input type="date" class="form-control" name="tanggal_transaksi[]" value="{{ date('Y-m-d') }}" required>
            </div>

            <div class="col-12">
                <label class="form-label">Subtotal</label>
                <input type="text" class="form-control subtotal-display" placeholder="Rp0" readonly>
            </div>

            <div class="col-12">
                <label class="form-label">Note</label>
                <textarea class="form-control" name="catatan[]" rows="2" placeholder="Catatan transaksi"></textarea>
            </div>
        </div>
    </div>
</template>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const produkWrapper = document.getElementById('produk-wrapper');
        const template = document.getElementById('produk-template');
        const btnTambahProduk = document.getElementById('btnTambahProduk');
        const grandTotalText = document.getElementById('grandTotalText');

        function formatRupiah(value) {
            const angka = parseInt(value || 0);
            return 'Rp' + angka.toLocaleString('id-ID');
        }

        function hitungTotalSemua() {
            let grandTotal = 0;

            document.querySelectorAll('.produk-item').forEach(function (item) {
                const qty = parseInt(item.querySelector('.item-qty')?.value || 0);
                const harga = parseInt(item.querySelector('.item-harga')?.value || 0);
                const subtotal = qty * harga;

                const subtotalDisplay = item.querySelector('.subtotal-display');
                if (subtotalDisplay) {
                    subtotalDisplay.value = formatRupiah(subtotal);
                }

                grandTotal += subtotal;
            });

            if (grandTotalText) {
                grandTotalText.textContent = formatRupiah(grandTotal);
            }
        }

        function bindProdukItem(container) {
            const qtyInput = container.querySelector('.item-qty');
            const hargaInput = container.querySelector('.item-harga');

            if (qtyInput) {
                qtyInput.addEventListener('input', hitungTotalSemua);
            }

            if (hargaInput) {
                hargaInput.addEventListener('input', hitungTotalSemua);
            }

            const btnHapus = container.querySelector('.btn-hapus-item');
            if (btnHapus) {
                btnHapus.addEventListener('click', function () {
                    container.remove();
                    hitungTotalSemua();
                });
            }
        }

        document.querySelectorAll('.produk-item').forEach(function (item) {
            bindProdukItem(item);
        });

        if (btnTambahProduk && template && produkWrapper) {
            btnTambahProduk.addEventListener('click', function () {
                const clone = template.content.cloneNode(true);
                produkWrapper.appendChild(clone);

                const items = document.querySelectorAll('.produk-item');
                const lastItem = items[items.length - 1];
                bindProdukItem(lastItem);
                hitungTotalSemua();
            });
        }

        hitungTotalSemua();
    });
</script>
@endpush