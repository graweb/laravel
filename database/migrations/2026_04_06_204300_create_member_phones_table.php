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
        Schema::create('member_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('company_members')->cascadeOnDelete();
            $table->string('country_code', 5);
            $table->string('phone_number', 30);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_phones');
    }
};
