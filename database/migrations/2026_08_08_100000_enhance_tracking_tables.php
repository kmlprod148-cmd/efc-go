<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visit_sessions', function (Blueprint $table) {
            $table->decimal('origin_lat', 10, 7)->nullable()->after('user_agent');
            $table->decimal('origin_lng', 10, 7)->nullable()->after('origin_lat');
            $table->unsignedInteger('eta_seconds')->nullable()->after('eta_seconds_initial');
            $table->unsignedInteger('distance_remaining_m')->nullable()->after('eta_seconds');
            $table->decimal('last_accuracy', 8, 2)->nullable()->after('last_lng');
            $table->decimal('last_speed', 8, 2)->nullable()->after('last_accuracy');
            $table->decimal('last_heading', 8, 2)->nullable()->after('last_speed');
            $table->boolean('off_route')->default(false)->after('last_heading');
        });

        Schema::create('location_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_session_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->decimal('speed', 8, 2)->nullable();
            $table->decimal('heading', 8, 2)->nullable();
            $table->unsignedBigInteger('recorded_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['visit_session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_points');

        Schema::table('visit_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'origin_lat',
                'origin_lng',
                'eta_seconds',
                'distance_remaining_m',
                'last_accuracy',
                'last_speed',
                'last_heading',
                'off_route',
            ]);
        });
    }
};
