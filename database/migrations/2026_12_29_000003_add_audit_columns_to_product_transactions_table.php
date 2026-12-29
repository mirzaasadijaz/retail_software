<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_transactions', function (Blueprint $table) {
            // Both nullable: movements recorded before this migration have neither.
            $table->foreignId('user_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->integer('balance_after')->nullable()->after('quantity');
            $table->index(['product_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('product_transactions', function (Blueprint $table) {
            // MySQL needs an index on product_id for its foreign key at all times.
            $table->index('product_id');
        });

        Schema::table('product_transactions', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'created_at']);
            $table->dropIndex(['created_at']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('balance_after');
        });
    }
};
