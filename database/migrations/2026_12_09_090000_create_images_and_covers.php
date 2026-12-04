<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Covers live in the database (the free host has no persistent disk). Stored base64, already shrunk by the browser.
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            $table->uuid('key')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mime', 20);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->longText('data');
            $table->timestamps();
        });
        Schema::table('trainings', function (Blueprint $table) {
            $table->uuid('cover_key')->nullable();
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->uuid('cover_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('cover_key'));
        Schema::table('trainings', fn (Blueprint $t) => $t->dropColumn('cover_key'));
        Schema::dropIfExists('images');
    }
};
