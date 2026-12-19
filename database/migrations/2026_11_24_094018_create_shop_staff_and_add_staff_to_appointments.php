<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_staff', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('shop_id')
                ->constrained('shops')
                ->cascadeOnDelete();

            $table->string('name', 120);

            $table->string('position', 100)
                ->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->softDeletes();

            $table->index(
                ['shop_id', 'is_active']
            );
        });

        Schema::create('shop_staff_service', function (Blueprint $table): void {
            $table->foreignId('shop_staff_id')
                ->constrained('shop_staff')
                ->cascadeOnDelete();

            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnDelete();

            $table->primary([
                'shop_staff_id',
                'service_id',
            ]);

            $table->index('service_id');
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('staff_id')
                ->nullable()
                ->constrained('shop_staff')
                ->restrictOnDelete();

            $table->string('staff_name_snapshot', 120)
                ->nullable();

            $table->index(
                [
                    'shop_id',
                    'appointment_date',
                    'staff_id',
                    'status',
                ],
                'appointments_staff_availability_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(
                'appointments_staff_availability_idx'
            );

            $table->dropConstrainedForeignId(
                'staff_id'
            );

            $table->dropColumn(
                'staff_name_snapshot'
            );
        });

        Schema::dropIfExists('shop_staff_service');

        Schema::dropIfExists('shop_staff');
    }
};