<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StokMasuk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokMasukApiController extends Controller
{
    public function index()
    {
        $data = StokMasuk::with(['barang','gudang'])
            ->orderBy('tanggal','desc')
            ->orderBy('id','desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    public function show($id)
    {
        $data = StokMasuk::with(['barang','gudang'])->find($id);

        if (!$data) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode'      => 'required|string|max:50',
            'nama'      => 'required|string|max:255',
            'jenis'     => 'required|string|max:50',
            'satuan'    => 'required|string|max:30',
            'jumlah'    => 'required|integer|min:1',
            'tanggal'   => 'required|date',
            'gudang_id' => 'required|exists:gudang,id',
        ]);

        $stokMasuk = null;

        DB::transaction(function () use ($validated, &$stokMasuk) {

            $barang = Barang::where('kode', $validated['kode'])->first();

            if (!$barang) {
                $barang = Barang::create([
                    'kode' => $validated['kode'],
                    'nama' => $validated['nama'],
                    'jenis' => $validated['jenis'],
                    'satuan' => $validated['satuan'],
                    'stok_unit' => 0,
                    'stok_dapat_dijual' => 0,
                    'gudang_id' => $validated['gudang_id'],
                ]);
            } else {
                $barang->update([
                    'nama' => $validated['nama'],
                    'jenis' => $validated['jenis'],
                    'satuan' => $validated['satuan'],
                    'gudang_id' => $validated['gudang_id'],
                ]);
            }

            $stokMasuk = StokMasuk::create([
                'barang_id' => $barang->id,
                'gudang_id' => $validated['gudang_id'],
                'jumlah' => $validated['jumlah'],
                'tanggal' => $validated['tanggal'],
            ]);

            // update stok
            $barang->increment('stok_unit', (int)$validated['jumlah']);
            $barang->increment('stok_dapat_dijual', (int)$validated['jumlah']);
        });

        return response()->json([
            'status' => 'created',
            'data' => $stokMasuk->load(['barang','gudang'])
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $stokMasuk = StokMasuk::with('barang')->find($id);

        if (!$stokMasuk) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'kode'      => 'required|string|max:50',
            'nama'      => 'required|string|max:255',
            'jenis'     => 'required|string|max:50',
            'satuan'    => 'required|string|max:30',
            'jumlah'    => 'required|integer|min:1',
            'tanggal'   => 'required|date',
            'gudang_id' => 'required|exists:gudang,id',
        ]);

        DB::transaction(function () use ($validated, $stokMasuk) {

            $oldBarang = $stokMasuk->barang;
            $oldJumlah = (int) $stokMasuk->jumlah;

            $newBarang = Barang::where('kode', $validated['kode'])->first();

            if (!$newBarang) {
                $newBarang = Barang::create([
                    'kode' => $validated['kode'],
                    'nama' => $validated['nama'],
                    'jenis' => $validated['jenis'],
                    'satuan' => $validated['satuan'],
                    'stok_unit' => 0,
                    'stok_dapat_dijual' => 0,
                    'gudang_id' => $validated['gudang_id'],
                ]);
            } else {
                $newBarang->update([
                    'nama' => $validated['nama'],
                    'jenis' => $validated['jenis'],
                    'satuan' => $validated['satuan'],
                    'gudang_id' => $validated['gudang_id'],
                ]);
            }

            // rollback stok lama
            if ($oldBarang) {
                $oldBarang->decrement('stok_unit', $oldJumlah);
                $oldBarang->decrement('stok_dapat_dijual', $oldJumlah);
            }

            $stokMasuk->update([
                'barang_id' => $newBarang->id,
                'gudang_id' => $validated['gudang_id'],
                'jumlah' => $validated['jumlah'],
                'tanggal' => $validated['tanggal'],
            ]);

            // apply stok baru
            $newBarang->increment('stok_unit', (int)$validated['jumlah']);
            $newBarang->increment('stok_dapat_dijual', (int)$validated['jumlah']);
        });

        return response()->json([
            'status' => 'success',
            'data' => $stokMasuk->fresh()->load(['barang','gudang'])
        ]);
    }

    public function destroy($id)
    {
        $stokMasuk = StokMasuk::with('barang')->find($id);

        if (!$stokMasuk) {
            return response()->json([
                'message' => 'Data tidak ditemukan'
            ], 404);
        }

        DB::transaction(function () use ($stokMasuk) {

            $barang = $stokMasuk->barang;
            $jumlah = (int) $stokMasuk->jumlah;

            $stokMasuk->delete();

            if ($barang) {
                $barang->decrement('stok_unit', $jumlah);
                $barang->decrement('stok_dapat_dijual', $jumlah);
            }
        });

        return response()->json([
            'status' => 'deleted'
        ]);
    }
}