<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cleanup_job_members', function (Blueprint $table) {
            $table->boolean('is_helper')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('cleanup_job_members', function (Blueprint $table) {
            $table->dropColumn('is_helper');
        });
    }
};
