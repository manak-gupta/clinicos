<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clinics are the tenants: every clinic-owned row below carries a clinic_id.
     */
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('specialty_type')->default('MedicalClinic');
            $table->string('tagline')->nullable();
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('address');
            $table->string('city');
            $table->string('timezone')->default('Asia/Kolkata');
            $table->text('about')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinics');
    }
};
