<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            // DPDP Act: record when, and to which privacy notice, the patient consented.
            $table->timestamp('consent_given_at')->nullable();
            $table->string('consent_version', 20)->nullable();
            $table->timestamps();
            // Online booking finds a returning patient by phone within the clinic.
            $table->index(['clinic_id', 'phone']);
            $table->index(['clinic_id', 'name']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status')->default('booked');
            $table->string('source')->default('online');
            $table->string('reason', 500)->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // Double-booking is impossible at the database level, even for two simultaneous
            // requests: a live appointment marks its slot as taken (1); a cancelled one stores
            // NULL, and a unique index treats NULLs as distinct, so the slot frees up again.
            $table->boolean('slot_taken')->nullable()->storedAs("CASE WHEN status = 'cancelled' THEN NULL ELSE TRUE END");
            $table->unique(['doctor_id', 'starts_at', 'slot_taken'], 'appointments_no_double_booking');

            $table->index(['clinic_id', 'starts_at']);
            $table->index(['status', 'starts_at', 'reminder_sent_at'], 'appointments_reminder_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('patients');
    }
};
