<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // recording | slides | file | link
            $table->string('title', 150);
            $table->string('url', 500);
            $table->timestamps();

            $table->index(['training_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_resources');
    }
};
