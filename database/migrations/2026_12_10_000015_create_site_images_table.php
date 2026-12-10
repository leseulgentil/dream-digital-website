<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_assets') && ! Schema::hasColumn('media_assets', 'folder')) {
            Schema::table('media_assets', function (Blueprint $table) {
                $table->string('folder', 60)->nullable()->after('filename')->index();
            });
        }

        if (! Schema::hasTable('site_images')) {
            Schema::create('site_images', function (Blueprint $table) {
                $table->id();
                // Clé stable utilisée par les vues : "home.hero", "partners.telna.logo"...
                $table->string('key', 150)->unique();
                $table->string('label', 200)->nullable();
                $table->string('group', 80)->nullable()->index();
                // Image d'origine livrée avec le thème (fichier du dépôt).
                $table->string('default_path', 500)->nullable();
                // Image téléversée par l'admin : remplace l'image d'origine.
                $table->foreignId('media_asset_id')->nullable()->constrained('media_assets')->nullOnDelete();
                $table->string('alt_fr', 220)->nullable();
                $table->string('alt_en', 220)->nullable();
                $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_images');

        if (Schema::hasTable('media_assets') && Schema::hasColumn('media_assets', 'folder')) {
            Schema::table('media_assets', function (Blueprint $table) {
                $table->dropIndex(['folder']);
                $table->dropColumn('folder');
            });
        }
    }
};
