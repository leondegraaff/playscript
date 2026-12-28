<?php

use App\Models\Production;
use App\Support\CueSync;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Scripts that were marked before there were cues. */
    public function up(): void
    {
        Production::query()->eachById(fn (Production $production) => CueSync::sync($production));
    }
};
