<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How many are broken, where it only said that something was.
     */
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->unsignedInteger('broken_quantity')->default(0);
        });
        DB::table('inventory_items')->where('needs_repair', true)->update(['broken_quantity' => 1]);
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('needs_repair');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->boolean('needs_repair')->default(false);
        });
        DB::table('inventory_items')->where('broken_quantity', '>', 0)->update(['needs_repair' => true]);
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('broken_quantity');
        });
    }
};
