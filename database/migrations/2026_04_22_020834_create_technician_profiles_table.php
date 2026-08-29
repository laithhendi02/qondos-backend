<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
       Schema::create('technician_profiles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('sub_category_id')->constrained('services'); // الفئة الفرعية
        $table->string('bank_name');
        $table->string('iban');
        // تم حذف حقل services (JSON) نهائياً
        $table->boolean('is_approved')->default(false);
        $table->boolean('is_available')->default(true);
        $table->float('average_rating')->default(0);
        $table->unsignedInteger('reviews_count')->default(0);
        $table->timestamps();
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_profiles');
    }
};