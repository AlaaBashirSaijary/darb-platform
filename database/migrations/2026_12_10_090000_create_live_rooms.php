<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->string('meeting_url', 500)->nullable()->change();
            $table->timestamp('live_started_at')->nullable();
            $table->timestamp('live_ended_at')->nullable();
            $table->unsignedInteger('live_epoch')->default(0);
        });

        // WebRTC signalling (offers/answers/ICE) relayed through our own server; short-lived rows.
        Schema::create('live_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 12);
            $table->text('payload');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['training_id', 'to_user_id', 'id']);
        });

        Schema::create('live_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['training_id', 'id']);
        });

        Schema::create('live_viewers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->boolean('hand_raised')->default(false);
            $table->unique(['training_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_viewers');
        Schema::dropIfExists('live_messages');
        Schema::dropIfExists('live_signals');
        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn(['live_started_at', 'live_ended_at', 'live_epoch']);
        });
    }
};
