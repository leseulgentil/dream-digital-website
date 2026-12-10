<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                // openai, anthropic, gemini, mistral, openai_compatible
                $table->string('driver', 40);
                $table->string('base_url', 300)->nullable();
                // Clé chiffrée avec APP_KEY (cast "encrypted"), jamais affichée en clair.
                $table->text('api_key')->nullable();
                $table->string('text_model', 120)->nullable();
                $table->string('image_model', 120)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_tested_at')->nullable();
                $table->boolean('last_test_ok')->nullable();
                $table->string('last_test_message', 300)->nullable();
                $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_usage_settings')) {
            Schema::create('ai_usage_settings', function (Blueprint $table) {
                $table->id();
                // article_generation, image_generation, seo_keywords, translation
                $table->string('usage', 60)->unique();
                $table->foreignId('ai_provider_id')->nullable()->constrained('ai_providers')->nullOnDelete();
                // Modèle propre à cet usage ; sinon celui du fournisseur.
                $table->string('model', 120)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_settings');
        Schema::dropIfExists('ai_providers');
    }
};
