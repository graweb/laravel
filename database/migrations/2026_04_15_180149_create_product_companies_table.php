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
        Schema::create('product_companies', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('product_id');

            $table->string('business_name');
            $table->string('product_type', 10);
            $table->boolean('is_active')->default(true);
            $table->text('description');

            $table->timestamps();

            // FK users
            $table->foreign('user_id')
                ->references('id')
                ->on('users');

            // FK companies
            $table->foreign('company_id')
                ->references('id')
                ->on('companies')
                ->cascadeOnDelete();

            // FK products
            $table->foreign('product_id')
                ->references('id')
                ->on('products');

            // Unique composto
            $table->unique(['company_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_companies');
    }
};
