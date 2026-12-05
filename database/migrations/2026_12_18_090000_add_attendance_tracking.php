<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('live_viewers', function (Blueprint $table) {
            $table->unsignedInteger('seconds_present')->default(0); // time actually spent in a live room while it was on air
        });
        Schema::table('certificates', function (Blueprint $table) {
            $table->unsignedSmallInteger('attended_minutes')->nullable(); // set only when attendance was verified by Darb Live
            $table->unsignedSmallInteger('session_minutes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn(['attended_minutes', 'session_minutes']));
        Schema::table('live_viewers', fn (Blueprint $t) => $t->dropColumn('seconds_present'));
    }
};
