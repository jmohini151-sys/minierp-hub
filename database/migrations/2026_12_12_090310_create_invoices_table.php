<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\InvoiceStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('status', 30)->default(InvoiceStatus::UNPAID->value);
            $table->string('currency', 3)->default('USD');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0.00);
            $table->decimal('balance_due', 12, 2);
            $table->date('issued_date');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->string('statement_s3_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Optimized composite indexes for AR aging bucket queries (0-30, 31-60, 60+)
            $table->index(['status', 'due_date']);
            $table->index(['customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
