<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainings', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->text('pay_instructions')->nullable();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('status', 12)->default('confirmed'); // pending | confirmed | rejected
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('commission', 10, 2)->default(0);
            $table->string('payment_ref', 120)->nullable();
            $table->uuid('proof_key')->nullable();
            $table->string('reject_reason', 200)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->index(['training_id', 'status']);
        });

        Schema::create('commission_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained('users')->cascadeOnDelete();
            $table->string('currency', 3);
            $table->decimal('amount', 10, 2);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_settlements');
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['training_id', 'status']);
            $table->dropColumn(['status', 'amount', 'currency', 'commission', 'payment_ref', 'proof_key', 'reject_reason', 'confirmed_at']);
        });
        Schema::table('trainings', function (Blueprint $table) {
            $table->dropColumn(['price', 'currency', 'pay_instructions']);
        });
    }
};
