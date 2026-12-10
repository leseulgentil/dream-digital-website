<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->string('locale', 5)->default('fr');
            $table->string('status', 20)->default('received')->index();
            $table->string('full_name', 160);
            $table->string('email', 190)->index();
            $table->string('phone', 80)->nullable();
            $table->json('scopes')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('processing_note')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_deletion_requests');
    }
};
