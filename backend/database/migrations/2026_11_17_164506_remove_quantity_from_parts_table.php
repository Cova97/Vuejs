<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * parts.quantity pasa a calcularse como la suma del stock en company_part.
     * Las cantidades actuales se conservan como stock de "Bodega principal".
     */
    public function up(): void
    {
        $parts = DB::table('parts')->where('quantity', '>', 0)->get(['id', 'quantity']);

        if ($parts->isNotEmpty()) {
            $now = now();

            $bodegaId = DB::table('companies')->where('rfc', 'BODEGA0000000')->value('id')
                ?? DB::table('companies')->insertGetId([
                    'name' => 'Bodega principal',
                    'rfc' => 'BODEGA0000000',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            foreach ($parts as $part) {
                DB::table('company_part')->insertOrIgnore([
                    'company_id' => $bodegaId,
                    'part_id' => $part->id,
                    'stock' => $part->quantity,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('parts', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(0)->after('description');
        });

        DB::table('parts')->update([
            'quantity' => DB::raw('(select coalesce(sum(stock), 0) from company_part where company_part.part_id = parts.id)'),
        ]);
    }
};
