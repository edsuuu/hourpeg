<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professionals', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->string('name');
            $table->string('email')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('procedure_professional', function (Blueprint $table): void {
            $table->foreignId('procedure_id')->constrained('procedures')->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained()->cascadeOnDelete();

            $table->primary(['procedure_id', 'professional_id']);
        });

        Schema::create('work_hours', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('professional_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->char('starts', 5);
            $table->char('ends', 5);
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['professional_id', 'weekday', 'starts']);
        });

        Schema::create('time_off', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('professional_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('tenant_id');
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->unique(['tenant_id', 'email']);
        });

        Schema::create('bookings', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('tenant_id');
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->foreignId('procedure_id')->nullable()->constrained('procedures')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->string('status', 20);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('procedure_name')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_email')->nullable();
            $table->string('note')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancelled_by', 20)->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->index(['professional_id', 'ends_at']);
        });

        Schema::create('booking_slots', function (Blueprint $table): void {
            $table->string('tenant_id');
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->dateTime('slot_at');
            $table->foreignUlid('booking_id')->constrained()->cascadeOnDelete();

            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->primary(['professional_id', 'slot_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('time_off');
        Schema::dropIfExists('work_hours');
        Schema::dropIfExists('procedure_professional');
        Schema::dropIfExists('professionals');
    }
};
