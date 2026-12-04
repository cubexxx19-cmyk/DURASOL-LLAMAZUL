<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos del sistema: una fila por colección (clientes, zonas, liquidaciones, créditos, balones...).
        Schema::create('glp_storage', function (Blueprint $table) {
            $table->string('key', 150)->primary();
            $table->longText('value')->nullable();
            $table->unsignedBigInteger('revision')->default(0)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Contador de revisiones para sincronizar varias computadoras.
        Schema::create('glp_sync_counter', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('value')->default(0);
        });

        DB::table('glp_sync_counter')->insert(['id' => 1, 'value' => 0]);
    }

    public function down(): void
    {
        Schema::dropIfExists('glp_sync_counter');
        Schema::dropIfExists('glp_storage');
    }
};
