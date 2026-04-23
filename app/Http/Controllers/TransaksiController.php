<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\TransaksiItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaksi::with(['items', 'pembayaran'])->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('kode_transaksi', 'like', '%' . $search . '%')
                    ->orWhereHas('items', function ($itemQ) use ($search) {
                        $itemQ->where('kode_barang', 'like', '%' . $search . '%')
                            ->orWhere('nama_barang', 'like', '%' . $search . '%')
                            ->orWhere('pemasok', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'paid') {
                $query->where(function ($q) {
                    $q->where('status', 'dibayar')
                        ->orWhereHas('pembayaran', function ($payQ) {
                            $payQ->where('status_pembayaran', 'berhasil');
                        });
                });
            }

            if ($request->status === 'unpaid') {
                $query->where(function ($q) {
                    $q->where(function ($subQ) {
                        $subQ->whereNull('status')
                            ->orWhere('status', 'pending')
                            ->orWhere('status', 'dibatalkan')
                            ->orWhere('status', '!=', 'dibayar');
                    })->where(function ($subQ) {
                        $subQ->whereDoesntHave('pembayaran')
                            ->orWhereHas('pembayaran', function ($payQ) {
                                $payQ->whereIn('status_pembayaran', ['pending', 'gagal', 'dibatalkan']);
                            });
                    });
                });
            }
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_transaksi', $request->tanggal);
        }

        $transaksi = $query->paginate(10)->withQueryString();

        $riwayatPembayaran = Transaksi::with(['items', 'pembayaran'])
            ->where(function ($q) {
                $q->where('status', 'dibayar')
                    ->orWhereHas('pembayaran', function ($payQ) {
                        $payQ->where('status_pembayaran', 'berhasil');
                    });
            })
            ->latest()
            ->take(5)
            ->get();

        $barang = Barang::with('gudang')->get();

        return view('transaksi.index', compact('transaksi', 'riwayatPembayaran', 'barang'));
    }

    public function create()
    {
        $barang = Barang::with('gudang')->get();

        return view('transaksi.create', compact('barang'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_barang' => 'required|array|min:1',
            'kode_barang.*' => 'required|string|max:255',

            'nama_barang' => 'required|array|min:1',
            'nama_barang.*' => 'required|string|max:255',

            'gudang' => 'required|array|min:1',
            'gudang.*' => 'required|string|max:255',

            'qty' => 'required|array|min:1',
            'qty.*' => 'required|integer|min:1',

            'harga' => 'required|array|min:1',
            'harga.*' => 'required',

            'pemasok' => 'required|array|min:1',
            'pemasok.*' => 'required|string|max:255',

            'tanggal_transaksi' => 'required|array|min:1',
            'tanggal_transaksi.*' => 'required|date',

            'catatan' => 'nullable|array',
            'catatan.*' => 'nullable|string',

            'redirect_mode' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $kodeTransaksi = 'TRX-' . date('YmdHis');
            $tanggalTransaksi = $request->tanggal_transaksi[0] ?? now()->toDateString();

            $totalHarga = 0;

            foreach ($request->qty as $index => $qty) {
                $harga = (int) preg_replace('/[^0-9]/', '', ($request->harga[$index] ?? 0));
                $totalHarga += ((int) $qty * $harga);
            }

            $transaksi = Transaksi::create([
                'kode_transaksi' => $kodeTransaksi,
                'tanggal_transaksi' => $tanggalTransaksi,
                'supplier_id' => null,
                'user_id' => auth()->id(),
                'total_harga' => $totalHarga,
                'catatan' => $request->catatan[0] ?? null,
                'status' => 'pending',
            ]);

            foreach ($request->kode_barang as $index => $kodeBarang) {
                $qty = (int) ($request->qty[$index] ?? 0);
                $harga = (int) preg_replace('/[^0-9]/', '', ($request->harga[$index] ?? 0));
                $subtotal = $qty * $harga;

                TransaksiItem::create([
                    'transaksi_id' => $transaksi->id,
                    'barang_id' => null,
                    'kode_barang' => $kodeBarang,
                    'nama_barang' => $request->nama_barang[$index] ?? '',
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                    'pemasok' => $request->pemasok[$index] ?? null,
                    'tanggal_transaksi' => $request->tanggal_transaksi[$index] ?? $tanggalTransaksi,
                    'catatan' => $request->catatan[$index] ?? null,
                ]);
            }

            DB::commit();

            // kalau klik "lanjut", masuk dulu ke halaman permintaan restok
            if ($request->redirect_mode === 'bayar') {
                return redirect()->route('transaksi.show', $transaksi->id)
                    ->with('success', 'Transaksi berhasil dibuat, lanjut ke permintaan restok.');
            }

            return redirect()->route('transaksi.index')
                ->with('success', 'Transaksi berhasil disimpan.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Transaksi gagal disimpan: ' . $th->getMessage());
        }
    }

    public function show($id)
    {
        $transaksi = Transaksi::with(['items', 'pembayaran'])->findOrFail($id);

        $statusPembayaran = data_get($transaksi, 'pembayaran.status_pembayaran');
        $isPaid = $transaksi->status === 'dibayar' || $statusPembayaran === 'berhasil';

        // kalau sudah paid, langsung ke halaman pembayaran berhasil
        if ($isPaid) {
            return redirect()->route('pembayaran.show', $transaksi->id);
        }

        // kalau unpaid, tampilkan halaman permintaan restok dulu
        return view('transaksi.show', compact('transaksi'));
    }

    public function edit($id)
    {
        $transaksi = Transaksi::with('items')->findOrFail($id);
        $barang = Barang::with('gudang')->get();

        return view('transaksi.edit', compact('transaksi', 'barang'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kode_barang' => 'required|array|min:1',
            'kode_barang.*' => 'required|string|max:255',

            'nama_barang' => 'required|array|min:1',
            'nama_barang.*' => 'required|string|max:255',

            'gudang' => 'required|array|min:1',
            'gudang.*' => 'required|string|max:255',

            'qty' => 'required|array|min:1',
            'qty.*' => 'required|integer|min:1',

            'harga' => 'required|array|min:1',
            'harga.*' => 'required',

            'pemasok' => 'required|array|min:1',
            'pemasok.*' => 'required|string|max:255',

            'tanggal_transaksi' => 'required|array|min:1',
            'tanggal_transaksi.*' => 'required|date',

            'catatan' => 'nullable|array',
            'catatan.*' => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $transaksi = Transaksi::findOrFail($id);

            if ($transaksi->status === 'dibayar') {
                return back()->with('error', 'Transaksi yang sudah dibayar tidak bisa diedit.');
            }

            $tanggalTransaksi = $request->tanggal_transaksi[0] ?? now()->toDateString();

            $totalHarga = 0;
            foreach ($request->qty as $index => $qty) {
                $harga = (int) preg_replace('/[^0-9]/', '', ($request->harga[$index] ?? 0));
                $totalHarga += ((int) $qty * $harga);
            }

            $transaksi->update([
                'tanggal_transaksi' => $tanggalTransaksi,
                'catatan' => $request->catatan[0] ?? null,
                'total_harga' => $totalHarga,
            ]);

            TransaksiItem::where('transaksi_id', $transaksi->id)->delete();

            foreach ($request->kode_barang as $index => $kodeBarang) {
                $qty = (int) ($request->qty[$index] ?? 0);
                $harga = (int) preg_replace('/[^0-9]/', '', ($request->harga[$index] ?? 0));
                $subtotal = $qty * $harga;

                TransaksiItem::create([
                    'transaksi_id' => $transaksi->id,
                    'barang_id' => null,
                    'kode_barang' => $kodeBarang,
                    'nama_barang' => $request->nama_barang[$index] ?? '',
                    'qty' => $qty,
                    'harga' => $harga,
                    'subtotal' => $subtotal,
                    'pemasok' => $request->pemasok[$index] ?? null,
                    'tanggal_transaksi' => $request->tanggal_transaksi[$index] ?? $tanggalTransaksi,
                    'catatan' => $request->catatan[$index] ?? null,
                ]);
            }

            DB::commit();

            return redirect()->route('transaksi.index')
                ->with('success', 'Transaksi berhasil diperbarui.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Transaksi gagal diperbarui: ' . $th->getMessage());
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            $transaksi = Transaksi::with('pembayaran')->findOrFail($id);

            TransaksiItem::where('transaksi_id', $transaksi->id)->delete();

            if ($transaksi->pembayaran) {
                $transaksi->pembayaran->delete();
            }

            $transaksi->delete();

            DB::commit();

            return redirect()->route('transaksi.index')
                ->with('success', 'Transaksi berhasil dihapus.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return back()->with('error', 'Transaksi gagal dihapus: ' . $th->getMessage());
        }
    }
}