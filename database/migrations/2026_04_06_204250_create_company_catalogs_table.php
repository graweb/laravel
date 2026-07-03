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
        Schema::create('company_catalogs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('catalog_id');
            $table->timestamps();
            $table->softDeletes();

            // FK companies
            $table->foreign('company_id')
                ->references('id')
                ->on('companies');

            // FK catalogs
            $table->foreign('catalog_id')
                ->references('id')
                ->on('catalogs');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_catalogs');
    }
};
