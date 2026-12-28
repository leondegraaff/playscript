<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availability_rounds', function (Blueprint $table) {
            $table->boolean('is_for_casting')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('availability_rounds', function (Blueprint $table) {
            $table->dropColumn('is_for_casting');
        });
    }
};
