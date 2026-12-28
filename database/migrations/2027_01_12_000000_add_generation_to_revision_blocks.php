<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // No foreign key: a revision keeps what was, also when a generation is gone.
        Schema::table('revision_blocks', function (Blueprint $table): void {
            $table->unsignedBigInteger('generation_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('revision_blocks', function (Blueprint $table): void {
            $table->dropColumn('generation_id');
        });
    }
};
