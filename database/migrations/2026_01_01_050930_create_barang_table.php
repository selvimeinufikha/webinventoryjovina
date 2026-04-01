<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id(); 
            $table->string('kode', 50)->unique();     
            $table->string('nama', 255);              
            $table->string('jenis', 50);              
            $table->string('satuan', 30);             

            $table->unsignedInteger('stok_unit')->default(0);
            $table->unsignedInteger('stok_dapat_dijual')->default(0);

            // Gudang aktif barang saat ini
            $table->foreignId('gudang_id')->constrained('gudang')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
