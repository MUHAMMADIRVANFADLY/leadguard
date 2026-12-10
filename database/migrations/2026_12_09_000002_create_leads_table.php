<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('company')->nullable();
            $table->string('service_type');
            $table->text('message');
            $table->string('source', 30)->default('web_form');
            $table->string('urgency', 20)->default('medium');
            $table->unsignedBigInteger('estimated_value')->default(0);
            $table->text('ai_summary')->nullable();
            $table->text('suggested_reply')->nullable();
            $table->string('triage_provider', 40)->nullable();
            $table->string('status', 30)->default('new');
            $table->unsignedInteger('response_latency_ms')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['workspace_id', 'urgency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
