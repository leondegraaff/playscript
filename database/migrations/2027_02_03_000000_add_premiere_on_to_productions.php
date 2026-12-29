<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->date('premiere_on')->nullable();
        });

        // From here on a change of the date is noticed.
        $days = DB::table('events')->where('kind', 'performance')->where('status', 'published')
            ->groupBy('production_id')->selectRaw('production_id, min(date) as day')->pluck('day', 'production_id');

        foreach ($days as $id => $day) {
            DB::table('productions')->where('id', $id)->update(['premiere_on' => $day]);
        }
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->dropColumn('premiere_on');
        });
    }
};
