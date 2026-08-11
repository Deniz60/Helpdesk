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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();

            // Ticket'ı açan müşteri (1-N: bir kullanıcı → çok ticket)
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();

            // Atanmış agent (1-N: bir agent → çok ticket); başlangıçta atanmamış olabilir
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();

            // Kategori (Zorunlu & Silmeyi Engelleyici restrictOnDelete)
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->string('subject');
            $table->text('description');
            $table->string('priority')->default('medium'); // low|medium|high|critical
            $table->string('status')->default('open');     // open|in_progress|resolved|closed

            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index('customer_id');
            $table->index('agent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
