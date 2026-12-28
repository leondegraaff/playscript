<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timeline_periods', function (Blueprint $table) {
            $table->string('department', 20)->nullable();
        });
        DB::table('timeline_periods')->where('progress_source', 'props_ready')
            ->update(['progress_source' => 'department_work', 'department' => 'props']);

        // Who still has to hear that something is theirs now.
        Schema::create('work_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_member_id')->constrained()->cascadeOnDelete();
            $table->string('work_type', 20);
            $table->unsignedBigInteger('work_id');
            $table->timestamps();
            $table->index(['work_type', 'work_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_assignments');
        DB::table('timeline_periods')->where('progress_source', 'department_work')->where('department', 'props')
            ->update(['progress_source' => 'props_ready']);
        DB::table('timeline_periods')->where('progress_source', 'department_work')
            ->update(['progress_source' => 'none']);
        Schema::table('timeline_periods', function (Blueprint $table) {
            $table->dropColumn('department');
        });
    }
};
