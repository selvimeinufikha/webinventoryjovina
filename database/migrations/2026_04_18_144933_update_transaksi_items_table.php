<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->string('kode_barang')->nullable()->after('transaksi_id');
            $table->string('nama_barang')->nullable()->after('kode_barang');
            $table->string('pemasok')->nullable()->after('subtotal');
            $table->date('tanggal_transaksi')->nullable()->after('pemasok');
            $table->text('catatan')->nullable()->after('tanggal_transaksi');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->dropColumn([
                'kode_barang',
                'nama_barang',
                'pemasok',
                'tanggal_transaksi',
                'catatan',
            ]);
        });
    }
};