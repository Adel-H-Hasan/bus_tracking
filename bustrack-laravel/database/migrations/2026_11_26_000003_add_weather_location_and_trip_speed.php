<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('universities', function (Blueprint $table) {
            $table->decimal('weather_lat', 8, 5)->nullable();
            $table->decimal('weather_lng', 8, 5)->nullable();
            $table->string('weather_location', 100)->nullable();
        });
        Schema::table('trips', function (Blueprint $table) {
            $table->decimal('speed_kmh', 5, 1)->nullable();
            $table->boolean('simulate_on_server')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn(['speed_kmh', 'simulate_on_server']));
        Schema::table('universities', fn (Blueprint $table) => $table->dropColumn(['weather_lat', 'weather_lng', 'weather_location']));
    }
};
