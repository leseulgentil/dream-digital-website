<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_leads', function (Blueprint $table) {
            $table->string('form_type', 40)->default('contact')->after('status')->index();
            $table->json('details')->nullable()->after('message');
            $table->timestamp('consent_at')->nullable()->after('details');
            $table->foreignId('assigned_to')->nullable()->after('consent_at')->constrained('users')->nullOnDelete();
            $table->text('internal_notes')->nullable()->after('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::table('contact_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropIndex(['form_type']);
            $table->dropColumn(['form_type', 'details', 'consent_at', 'internal_notes']);
        });
    }
};
