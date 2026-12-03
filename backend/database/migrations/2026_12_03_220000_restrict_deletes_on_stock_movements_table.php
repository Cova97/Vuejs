<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Antes: si se borraba una pieza o una empresa, su historial se borraba con ella (cascade).
| Ahora: la base de datos NO deja borrar una pieza o empresa que tenga movimientos (restrict).
|
| Es una segunda protección: PartService y CompanyService ya revisan esto y responden 422
| con un mensaje claro. Pero si algún día alguien borra desde otro lado (tinker, un seeder...),
| MySQL lo impide igual y el historial nunca se pierde.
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
