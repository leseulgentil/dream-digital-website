<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name_fr', 120);
            $table->string('name_en', 120);
            $table->string('description_fr', 255)->nullable();
            $table->string('description_en', 255)->nullable();
            $table->string('status', 30)->default('operational');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_public')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('service_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_status_id')->constrained('service_statuses')->cascadeOnDelete();
            $table->string('title_fr', 190);
            $table->string('title_en', 190)->nullable();
            $table->text('body_fr')->nullable();
            $table->text('body_en')->nullable();
            $table->string('severity', 20)->default('minor');
            $table->string('status', 20)->default('investigating')->index();
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_incidents');
        Schema::dropIfExists('service_statuses');
    }
};
