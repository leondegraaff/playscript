<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lent to people outside of a production, and labels to scan.
     */
    public function up(): void
    {
        Schema::create('inventory_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('borrower_name', 100);
            $table->string('borrower_phone', 50)->nullable();
            $table->date('return_by')->nullable();
            $table->foreignId('lent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->string('owner_name', 100)->nullable();
            $table->string('owner_phone', 50)->nullable();
            $table->string('owner_email')->nullable();
        });

        Schema::create('label_formats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('style', 20);
            $table->json('layout');
            $table->timestamps();
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('code', 8)->nullable()->unique();
        });
        // What a code looks like is in InventoryItem::newCode().
        foreach (DB::table('inventory_items')->orderBy('id')->pluck('id') as $id) {
            do {
                $code = implode('', array_map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)], range(1, 8)));
            } while (DB::table('inventory_items')->where('code', $code)->exists());
            DB::table('inventory_items')->where('id', $id)->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropUnique(['code']);
        });
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('code');
        });
        Schema::dropIfExists('label_formats');
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn(['owner_name', 'owner_phone', 'owner_email']);
        });
        Schema::dropIfExists('inventory_loans');
    }
};
