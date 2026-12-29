<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // decimal(10,2) overflowed for large quantity x price combinations. SQLite
        // ignores precision, and changing a column there means rebuilding the
        // table that product_transactions cascades from, so it is left alone.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('net_total', 15, 2)->default(0)->change();
            });
        }

        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
            $table->index('name');
            $table->index('quantity');
        });
    }

    public function down(): void
    {
        // net_total stays wide: narrowing it again could truncate stored values.
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropIndex(['quantity']);
            $table->dropSoftDeletes();
        });
    }
};
