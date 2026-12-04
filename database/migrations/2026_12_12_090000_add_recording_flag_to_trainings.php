<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only a flag so attendees are told the session is being recorded; the file itself stays in the trainer's browser.
        Schema::table('trainings', fn (Blueprint $t) => $t->boolean('live_recording')->default(false));
    }

    public function down(): void
    {
        Schema::table('trainings', fn (Blueprint $t) => $t->dropColumn('live_recording'));
    }
};
