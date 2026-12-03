<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Historial de inventario: solo se agregan filas, nunca se editan.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('type', 10);

            // Diferencia aplicada: positiva si subió, negativa si bajó.
            $table->integer('quantity');

            $table->unsignedInteger('stock_after');

            $table->string('note')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'created_at']);
            $table->index(['part_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
