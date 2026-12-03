<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Impide en la BD borrar piezas o empresas con historial (los servicios ya lo validan).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['part_id']);
            $table->dropForeign(['company_id']);

            $table->foreign('part_id')->references('id')->on('parts')->restrictOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropForeign(['part_id']);
            $table->dropForeign(['company_id']);

            $table->foreign('part_id')->references('id')->on('parts')->cascadeOnDelete();
            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
        });
    }
};
