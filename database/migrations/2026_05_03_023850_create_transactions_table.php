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
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->enum('type', ['deposit', 'payment', 'earning', 'fee', 'payout']);
        // deposit = شحن من الإدارة
        // payment = دفع من العميل
        // earning = إضافة لرصيد الفني
        // fee = عمولة التطبيق (تخصم من الفني أو تسجل دين)
        // payout = طلب تحويل من الفني
        $table->decimal('amount', 10, 2);
        $table->decimal('balance_before', 10, 2)->nullable();
        $table->decimal('balance_after', 10, 2)->nullable();
        $table->string('description')->nullable();
        $table->nullableMorphs('reference'); // يخزن نوع و id المرتبط (مثل Order)
        $table->string('receipt_image')->nullable(); // لطلب التحويل
        $table->enum('status', ['pending', 'completed', 'rejected'])->default('completed');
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
