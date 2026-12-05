<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_qa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->string('question', 300);
            $table->text('answer')->nullable();
            $table->timestamps();
            $table->index('training_id');
        });
        Schema::table('trainings', function (Blueprint $table) {
            $table->timestamp('recap_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('trainings', fn (Blueprint $table) => $table->dropColumn('recap_sent_at'));
        Schema::dropIfExists('training_qa');
    }
};
