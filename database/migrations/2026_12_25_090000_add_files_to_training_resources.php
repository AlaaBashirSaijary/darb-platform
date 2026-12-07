<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('training_resources', function (Blueprint $table) {
            $table->string('url', 500)->nullable()->change();
            $table->string('path', 300)->nullable();
            $table->string('original_name', 200)->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('training_resources', function (Blueprint $table) {
            $table->dropColumn(['path', 'original_name', 'mime', 'size']);
        });
    }
};
