<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pembayaran;
use App\Models\PergerakanStok;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;
use Midtrans\Snap;
use Midtrans\Transaction;

class PembayaranController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = trim((string) config('midtrans.server_key'));
        Config::$clientKey = trim((string) config('midtrans.client_key'));
        Config::$isProduction = filter_var(config('midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        Config::$isSanitized = filter_var(config('midtrans.is_sanitized', true), FILTER_VALIDATE_BOOLEAN);
        Config::$is3ds = filter_var(config('midtrans.is_3ds', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function show($id)
    {
        $transaksi = Transaksi::with(['items', 'pembayaran'])->findOrFail($id);

        return view('pembayaran.show', compact('transaksi'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'transaksi_id'      => 'required|exists:transaksi,id',
            'metode_pembayaran' => 'required|in:qris,virtual_account',
            'bank'              => 'nullable|string|in:bca,bni,bri,mandiri',
            'keterangan'        => 'nullable|string',
        ]);

        DB::beginTransaction();

        try {
            $serverKey = trim((string) config('midtrans.server_key'));
            $clientKey = trim((string) config('midtrans.client_key'));

            if (empty($serverKey)) {
                throw new \Exception('MIDTRANS_SERVER_KEY belum diisi.');
            }

            if (empty($clientKey)) {
                throw new \Exception('MIDTRANS_CLIENT_KEY belum diisi.');
            }

            $transaksi = Transaksi::with(['items', 'pembayaran'])->findOrFail($request->transaksi_id);

            if ($transaksi->status === 'dibayar') {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi ini sudah dibayar.',
                ], 400);
            }

            if ((int) $transaksi->total_harga <= 0) {
                throw new \Exception('Total transaksi tidak valid.');
            }

            if ($request->metode_pembayaran === 'virtual_account' && empty($request->bank)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Bank wajib dipilih untuk pembayaran virtual account.',
                ], 422);
            }

            $orderId = 'PAY-' . $transaksi->id . '-' . time();

            $keterangan = $request->keterangan;
            if ($request->metode_pembayaran === 'virtual_account' && $request->bank) {
                $keterangan = 'Pembayaran VA Bank ' . strtoupper($request->bank);
            } elseif ($request->metode_pembayaran === 'qris') {
                $keterangan = 'Pembayaran via QRIS';
            }

            $enabledPayments = [];

            if ($request->metode_pembayaran === 'qris') {
                $enabledPayments = ['qris'];
            } elseif ($request->metode_pembayaran === 'virtual_account') {
                switch ($request->bank) {
                    case 'bca':
                        $enabledPayments = ['bca_va'];
                        break;
                    case 'bni':
                        $enabledPayments = ['bni_va'];
                        break;
                    case 'bri':
                        $enabledPayments = ['bri_va'];
                        break;
                    case 'mandiri':
                        $enabledPayments = ['echannel'];
                        break;
                }
            }

            if (empty($enabledPayments)) {
                throw new \Exception('Metode pembayaran Midtrans tidak valid.');
            }

            Pembayaran::updateOrCreate(
                ['transaksi_id' => $transaksi->id],
                [
                    'kode_pembayaran'    => $orderId,
                    'tanggal_pembayaran' => now()->toDateString(),
                    'jumlah_bayar'       => (int) $transaksi->total_harga,
                    'metode_pembayaran'  => $request->metode_pembayaran,
                    'status_pembayaran'  => 'pending',
                    'keterangan'         => $keterangan,
                ]
            );

            $params = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => (int) $transaksi->total_harga,
                ],
                'customer_details' => [
                    'first_name' => $transaksi->nama_customer ?? 'Customer',
                    'email'      => $transaksi->email_customer ?? 'customer@example.com',
                ],
                'enabled_payments' => $enabledPayments,
            ];

            $snapToken = Snap::getSnapToken($params);

            DB::commit();

            return response()->json([
                'success'  => true,
                'token'    => $snapToken,
                'order_id' => $orderId,
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error('Midtrans payment error', [
                'message' => $th->getMessage(),
                'transaksi_id' => $request->transaksi_id,
                'metode_pembayaran' => $request->metode_pembayaran,
                'bank' => $request->bank,
                'server_key_prefix' => substr((string) config('midtrans.server_key'), 0, 20),
                'client_key_prefix' => substr((string) config('midtrans.client_key'), 0, 20),
                'is_production' => config('midtrans.is_production'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat transaksi Midtrans: ' . $th->getMessage(),
            ], 500);
        }
    }

    public function cekStatus($id)
    {
        DB::beginTransaction();

        try {
            $transaksi = Transaksi::with(['items', 'pembayaran'])->findOrFail($id);

            if (!$transaksi->pembayaran) {
                DB::rollBack();

                return redirect()->route('transaksi.index')
                    ->with('error', 'Data pembayaran belum ada.');
            }

            $orderId = $transaksi->pembayaran->kode_pembayaran;

            if (empty($orderId)) {
                DB::rollBack();

                return redirect()->route('transaksi.index')
                    ->with('error', 'Kode pembayaran tidak ditemukan.');
            }

            $status = Transaction::status($orderId);
            $transactionStatus = $status->transaction_status ?? null;
            $fraudStatus = $status->fraud_status ?? null;

            if ($transactionStatus === 'capture') {
                if ($fraudStatus === 'challenge') {
                    $transaksi->pembayaran->update([
                        'status_pembayaran' => 'challenge',
                    ]);
                } else {
                    $transaksi->pembayaran->update([
                        'status_pembayaran' => 'berhasil',
                    ]);
                    $transaksi->update([
                        'status' => 'dibayar',
                    ]);
                    $this->prosesStokMasuk($transaksi);
                }
            } elseif ($transactionStatus === 'settlement') {
                $transaksi->pembayaran->update([
                    'status_pembayaran' => 'berhasil',
                ]);
                $transaksi->update([
                    'status' => 'dibayar',
                ]);
                $this->prosesStokMasuk($transaksi);
            } elseif ($transactionStatus === 'pending') {
                $transaksi->pembayaran->update([
                    'status_pembayaran' => 'pending',
                ]);
            } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
                $transaksi->pembayaran->update([
                    'status_pembayaran' => $transactionStatus,
                ]);
                $transaksi->update([
                    'status' => 'dibatalkan',
                ]);
            }

            DB::commit();

            $transaksi->refresh();
            $transaksi->load(['items', 'pembayaran']);

            return view('pembayaran.show', compact('transaksi'));
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error('Midtrans cek status error', [
                'message' => $th->getMessage(),
                'transaksi_id' => $id,
            ]);

            return redirect()->back()->with('error', 'Gagal cek status pembayaran: ' . $th->getMessage());
        }
    }

    public function batalkan($id)
    {
        DB::beginTransaction();

        try {
            $transaksi = Transaksi::with('pembayaran')->findOrFail($id);

            if ($transaksi->pembayaran) {
                $transaksi->pembayaran->update([
                    'status_pembayaran' => 'dibatalkan',
                ]);
            }

            $transaksi->update([
                'status' => 'dibatalkan',
            ]);

            DB::commit();

            return redirect()->route('transaksi.index')
                ->with('success', 'Transaksi berhasil dibatalkan.');
        } catch (\Throwable $th) {
            DB::rollBack();

            return back()->with('error', 'Transaksi gagal dibatalkan: ' . $th->getMessage());
        }
    }

    public function notificationHandler(Request $request)
    {
        DB::beginTransaction();

        try {
            $notification = new Notification();

            $transactionStatus = $notification->transaction_status;
            $fraudStatus = $notification->fraud_status ?? null;
            $orderId = $notification->order_id;

            $pembayaran = Pembayaran::where('kode_pembayaran', $orderId)->first();

            if (!$pembayaran) {
                DB::rollBack();

                Log::warning('Midtrans notification: pembayaran tidak ditemukan', [
                    'order_id' => $orderId,
                ]);

                return response()->json([
                    'message' => 'Pembayaran tidak ditemukan',
                ], 404);
            }

            if ($pembayaran->status_pembayaran === 'berhasil') {
                DB::commit();

                return response()->json([
                    'message' => 'Already processed',
                ]);
            }

            $transaksi = Transaksi::with('items')->findOrFail($pembayaran->transaksi_id);

            if ($transactionStatus === 'capture') {
                if ($fraudStatus === 'challenge') {
                    $pembayaran->update([
                        'status_pembayaran' => 'challenge',
                    ]);
                } elseif ($fraudStatus === 'accept') {
                    $pembayaran->update([
                        'status_pembayaran' => 'berhasil',
                    ]);
                    $transaksi->update([
                        'status' => 'dibayar',
                    ]);
                    $this->prosesStokMasuk($transaksi);
                }
            } elseif ($transactionStatus === 'settlement') {
                $pembayaran->update([
                    'status_pembayaran' => 'berhasil',
                ]);
                $transaksi->update([
                    'status' => 'dibayar',
                ]);
                $this->prosesStokMasuk($transaksi);
            } elseif ($transactionStatus === 'pending') {
                $pembayaran->update([
                    'status_pembayaran' => 'pending',
                ]);
            } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
                $pembayaran->update([
                    'status_pembayaran' => $transactionStatus,
                ]);
                $transaksi->update([
                    'status' => 'dibatalkan',
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'OK',
            ]);
        } catch (\Throwable $th) {
            DB::rollBack();

            Log::error('Midtrans notification error', [
                'message' => $th->getMessage(),
                'payload' => $request->all(),
            ]);

            return response()->json([
                'message' => 'Notification handler gagal: ' . $th->getMessage(),
            ], 500);
        }
    }

    private function prosesStokMasuk($transaksi)
    {
        foreach ($transaksi->items as $item) {
            if (!$item->barang_id) {
                continue;
            }

            $barang = Barang::find($item->barang_id);

            if (!$barang) {
                continue;
            }

            $sudahAda = PergerakanStok::where('transaksi_id', $transaksi->id)
                ->where('barang_id', $barang->id)
                ->where('jenis', 'masuk')
                ->exists();

            if ($sudahAda) {
                continue;
            }

            $barang->increment('stok', $item->qty);

            PergerakanStok::create([
                'barang_id'    => $barang->id,
                'transaksi_id' => $transaksi->id,
                'jenis'        => 'masuk',
                'qty'          => $item->qty,
                'keterangan'   => 'Stok masuk dari transaksi ' . $transaksi->kode_transaksi,
                'tanggal'      => now()->toDateString(),
            ]);
        }
    }
}