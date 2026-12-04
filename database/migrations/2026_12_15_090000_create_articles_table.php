<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->string('locale', 5)->default('ar');
            $table->string('title', 150);
            $table->string('excerpt', 300)->nullable();
            $table->longText('body');
            $table->uuid('cover_key')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['locale', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
