<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('headline', 120)->nullable();
            $table->string('bio', 600)->nullable();
            $table->string('city', 60)->nullable();
            $table->boolean('is_public')->default(false); // opt-in: listed in the member directory
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('followed_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'followed_id']);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // question | experience | meetup
            $table->string('category', 30)->default('skills');
            $table->string('title', 150);
            $table->text('body');
            $table->unsignedSmallInteger('reports_count')->default(0);
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('post_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_reports');
        Schema::dropIfExists('replies');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('follows');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['headline', 'bio', 'city', 'is_public']);
        });
    }
};
