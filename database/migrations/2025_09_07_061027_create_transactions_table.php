<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['deposit', 'withdrawal', 'transfer']);
            $table->unsignedBigInteger('amount'); // always positive
            $table->string('memo')->nullable();

            // For admin-triggered actions (who performed it)
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();

            // For transfers, who sent / received
            $table->foreignId('from_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->foreignId('to_account_id')->nullable()->constrained('accounts')->nullOnDelete();

            // prevent duplicates when you retry requests
            $table->uuid('idempotency_key')->nullable()->unique();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
