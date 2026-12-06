<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Archivo histórico de liquidaciones. Al iniciar un nuevo mes, las
     * liquidaciones del periodo anterior se guardan aquí antes de limpiarse,
     * para que sigan disponibles en las consultas (pestaña Detalle).
     */
    public function up(): void
    {
        Schema::create('glp_liquidation_archive', function (Blueprint $table) {
            $table->id();
            $table->string('liq_id', 255)->unique();
            $table->date('sale_date')->nullable()->index();
            $table->longText('payload');
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('glp_liquidation_archive');
    }
};
