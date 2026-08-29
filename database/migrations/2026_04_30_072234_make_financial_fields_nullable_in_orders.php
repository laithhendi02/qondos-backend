<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{ 
    public function up(): void
  { 
    Schema::table('orders', function (Blueprint $table) {
        $table->decimal('total_amount', 8, 2)->nullable()->change();
        $table->decimal('app_fee', 8, 2)->nullable()->change();
        $table->decimal('technician_amount', 8, 2)->nullable()->change();
    });
  }

  public function down(): void
  {
    Schema::table('orders', function (Blueprint $table) {
        $table->decimal('total_amount', 8, 2)->nullable(false)->change();
        $table->decimal('app_fee', 8, 2)->nullable(false)->change();
        $table->decimal('technician_amount', 8, 2)->nullable(false)->change();
    });
  }
};
