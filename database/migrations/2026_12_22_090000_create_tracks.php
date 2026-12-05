<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('category', 20)->default('skills');
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->text('pay_instructions')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->uuid('cover_key')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('track_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('confirmed'); // pending | confirmed | rejected
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('commission', 10, 2)->default(0);
            $table->string('payment_ref', 120)->nullable();
            $table->uuid('proof_key')->nullable();
            $table->string('reject_reason', 200)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['track_id', 'user_id']);
            $table->index(['track_id', 'status']);
        });

        Schema::create('track_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('track_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 1000);
            $table->timestamps();
            $table->index(['track_id', 'id']);
        });

        Schema::table('trainings', function (Blueprint $table) {
            $table->foreignId('track_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('registrations', function (Blueprint $table) {
            $table->unsignedBigInteger('track_enrollment_id')->nullable()->index(); // access granted through a track enrollment
        });
        Schema::table('certificates', function (Blueprint $table) {
            $table->unsignedSmallInteger('sessions_attended')->nullable();
            $table->unsignedSmallInteger('sessions_total')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('certificates', fn (Blueprint $t) => $t->dropColumn(['sessions_attended', 'sessions_total']));
        Schema::table('registrations', function (Blueprint $t) {
            $t->dropIndex(['track_enrollment_id']);
            $t->dropColumn('track_enrollment_id');
        });
        Schema::table('trainings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('track_id');
        });
        Schema::dropIfExists('track_posts');
        Schema::dropIfExists('track_enrollments');
        Schema::dropIfExists('tracks');
    }
};
