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
        Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('customer_id')->constrained('users');
        $table->foreignId('technician_id')->nullable()->constrained('users');
        $table->foreignId('service_id')->constrained('services'); // خدمة الصيانة
        $table->enum('type', ['maintenance', 'special'])->default('maintenance');
        $table->enum('visit_time', ['immediate', 'scheduled']);
        $table->dateTime('scheduled_at')->nullable();
        $table->text('comment')->nullable();
        $table->enum('payment_method', ['cash', 'online'])->default('cash');
        $table->decimal('total_amount', 8, 2);
        $table->decimal('app_fee', 8, 2);
        $table->decimal('technician_amount', 8, 2);
        $table->string('status')->default('pending_technician');
        // الحالات: pending_technician, pending_customer, in_progress,
        // waiting_customer_confirmation, completed, rejected, canceled
        $table->timestamps();});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
