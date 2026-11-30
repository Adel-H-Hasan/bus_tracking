<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->unsignedInteger('bus_limit');
            $t->unsignedInteger('student_limit');
            $t->unsignedInteger('ai_limit');
            $t->unsignedInteger('monthly_fils');
        });
        Schema::create('universities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained();
            $t->string('name');
            $t->string('status')->default('trial');
            $t->dateTime('renews_at');
            $t->string('stripe_account')->nullable();
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('university_id')->nullable()->constrained();
            $t->string('role')->default('student');
            $t->string('phone', 30)->nullable();
            $t->boolean('enabled')->default(true);
            $t->index(['university_id', 'role']);
        });
        $this->tenantTable('invitations', function (Blueprint $t) {
            $t->string('email');
            $t->string('role');
            $t->string('token_hash')->unique();
            $t->dateTime('expires_at');
            $t->timestamp('accepted_at')->nullable();
        });
        $this->tenantTable('bus_routes', function (Blueprint $t) {
            $t->string('name');
            $t->json('stops');
        });
        $this->tenantTable('buses', function (Blueprint $t) {
            $t->string('name');
            $t->unsignedSmallInteger('capacity');
            $t->foreignId('bus_route_id')->constrained();
            $t->foreignId('driver_id')->nullable()->unique()->constrained('users');
        });
        $this->tenantTable('schedules', function (Blueprint $t) {
            $t->foreignId('bus_id')->constrained();
            $t->string('label');
            $t->dateTime('starts_at')->index();
        });
        $this->tenantTable('semesters', function (Blueprint $t) {
            $t->string('name');
            $t->date('starts_on');
            $t->date('ends_on');
            $t->unsignedInteger('price_fils');
        });
        $this->tenantTable('passes', function (Blueprint $t) {
            $t->foreignId('student_id')->constrained('users');
            $t->foreignId('semester_id')->constrained();
            $t->string('qr_token', 48)->unique();
            $t->string('status');
            $t->timestamp('reminded_at')->nullable();
            $t->unique(['student_id', 'semester_id']);
        });
        $this->tenantTable('payments', function (Blueprint $t) {
            $t->foreignId('student_id')->nullable()->constrained('users');
            $t->foreignId('semester_id')->nullable()->constrained();
            $t->string('type');
            $t->string('provider');
            $t->string('status');
            $t->string('reference')->unique();
            $t->string('gateway_id')->nullable()->unique();
            $t->unsignedInteger('amount_fils');
            $t->string('currency', 3)->default('JOD');
            $t->timestamp('expires_at')->nullable();
            $t->index(['student_id', 'semester_id', 'status']);
        });
        $this->tenantTable('trips', function (Blueprint $t) {
            $t->foreignId('driver_id')->constrained('users');
            $t->foreignId('bus_id')->constrained();
            $t->foreignId('active_bus_id')->nullable()->unique()->constrained('buses');
            $t->foreignId('schedule_id')->nullable()->constrained();
            $t->dateTime('started_at');
            $t->timestamp('ended_at')->nullable();
            $t->boolean('demo')->default(false);
            $t->unsignedSmallInteger('riders')->default(0);
            $t->unsignedSmallInteger('fulfilled_waits')->default(0);
            $t->decimal('lat', 9, 6)->nullable();
            $t->decimal('lng', 9, 6)->nullable();
            $t->timestamp('located_at')->nullable();
            $t->index(['university_id', 'driver_id', 'started_at']);
        });
        $this->tenantTable('trip_locations', function (Blueprint $t) {
            $t->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $t->decimal('lat', 9, 6);
            $t->decimal('lng', 9, 6);
        });
        $this->tenantTable('waits', function (Blueprint $t) {
            $t->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->unique()->constrained('users');
            $t->decimal('lat', 9, 6);
            $t->decimal('lng', 9, 6);
            $t->dateTime('expires_at')->index();
        });
        $this->tenantTable('boardings', function (Blueprint $t) {
            $t->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $t->string('pass_hash', 64);
            $t->unique(['trip_id', 'pass_hash']);
        });
        $this->tenantTable('feedback', function (Blueprint $t) {
            $t->foreignId('student_id')->constrained('users');
            $t->foreignId('bus_id')->nullable()->constrained();
            $t->text('body');
            $t->string('category')->nullable();
            $t->string('urgency')->nullable();
            $t->string('sentiment')->nullable();
            $t->string('model')->nullable();
            $t->timestamp('classified_at')->nullable();
            $t->timestamp('reviewed_at')->nullable();
        });
        $this->tenantTable('summaries', function (Blueprint $t) {
            $t->date('period');
            $t->text('body');
            $t->unsignedSmallInteger('sample_size');
            $t->unique(['university_id', 'period']);
        });
        $this->tenantTable('ai_usage', function (Blueprint $t) {
            $t->string('month', 7);
            $t->unsignedInteger('requests')->default(0);
            $t->unsignedInteger('tokens')->default(0);
            $t->unique(['university_id', 'month']);
        });
    }

    private function tenantTable(string $name, Closure $columns): void
    {
        Schema::create($name, function (Blueprint $t) use ($columns) {
            $t->id();
            $t->foreignId('university_id')->constrained();
            $t->timestamps();
            $columns($t);
        });
    }

    public function down(): void
    {
        foreach (['ai_usage', 'summaries', 'feedback', 'boardings', 'waits', 'trip_locations', 'trips',
            'payments', 'passes', 'semesters', 'schedules', 'buses', 'bus_routes', 'invitations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['university_id']);
            $t->dropIndex(['university_id', 'role']);
            $t->dropColumn(['university_id', 'role', 'phone', 'enabled']);
        });
        Schema::dropIfExists('universities');
        Schema::dropIfExists('plans');
    }
};
