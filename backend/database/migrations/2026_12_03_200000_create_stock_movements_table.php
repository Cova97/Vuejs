<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tabla stock_movements: el "historial" del inventario.
|
| Cada fila es UN movimiento: "el usuario U, en la empresa E, metió/sacó N piezas P".
| Nunca se edita ni se borra un movimiento: solo se agregan filas nuevas.
| Así siempre puedes saber por qué el stock tiene el valor que tiene.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            // foreignId('part_id') crea una columna part_id y constrained() la "amarra"
            // a parts.id: MySQL no deja guardar un part_id que no exista.
            // cascadeOnDelete: si se borra la pieza (o la empresa), se borra su historial.
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            // Quién hizo el movimiento. nullable + nullOnDelete: si algún día borras
            // al usuario, el movimiento se queda (con user_id vacío) para no perder la historia.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // 'entrada', 'salida' o 'ajuste' (ver app/Enums/StockMovementType.php).
            $table->string('type', 10);

            // Cuánto cambió el stock: positivo si subió (+5), negativo si bajó (-3).
            $table->integer('quantity');

            // Cuánto stock quedó después del movimiento (útil para leer el historial).
            $table->unsignedInteger('stock_after');

            $table->string('note')->nullable();

            // created_at = "cuándo" se hizo el movimiento.
            $table->timestamps();

            // Índices: hacen rápidas las consultas del historial por empresa y por pieza.
            $table->index(['company_id', 'created_at']);
            $table->index(['part_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
