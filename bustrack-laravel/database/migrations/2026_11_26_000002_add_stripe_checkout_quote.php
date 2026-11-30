<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['semesters', 'payments'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedInteger('stripe_price_cents')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['payments', 'semesters'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('stripe_price_cents'));
        }
    }
};
