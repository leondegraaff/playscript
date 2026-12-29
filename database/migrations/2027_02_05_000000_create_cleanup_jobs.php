<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->timestamp('cleanup_shared_at')->nullable();
        });

        Schema::create('cleanup_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->string('audience', 20)->default('members');
            $table->string('destination', 100)->nullable();
            $table->string('extra', 500)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('production_members')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cleanup_job_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cleanup_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->unique(['cleanup_job_id', 'production_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cleanup_job_members');
        Schema::dropIfExists('cleanup_jobs');
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('cleanup_shared_at');
        });
    }
};
