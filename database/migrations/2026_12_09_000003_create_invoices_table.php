<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number')->unique();
            $table->string('title');
            $table->unsignedBigInteger('amount');
            $table->string('status', 30)->default('sent');
            $table->date('due_date');
            $table->boolean('reminder_paused')->default(false);
            $table->string('pause_reason')->nullable();
            $table->timestamp('last_reminded_at')->nullable();
            $table->unsignedInteger('reminder_count')->default(0);
            $table->string('payment_token', 64)->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['due_date', 'reminder_paused']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
