<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cv_analysis', function (Blueprint $table) {
            // 'visitor' = analyse sans compte GORIYA (quota par appareil), 'member' = utilisateur connecté.
            $table->string('source', 20)->default('member')->after('status');
            $table->string('device_id')->nullable()->after('source');
            $table->string('user_id')->nullable()->after('device_id');
            // Fichier d'origine (disque privé) et données extraites du CV.
            $table->string('stored_file')->nullable()->after('user_id');
            $table->json('profile')->nullable()->after('stored_file');
            $table->string('candidate_name')->nullable()->after('profile');
            $table->string('candidate_email')->nullable()->after('candidate_name');
            $table->string('candidate_phone')->nullable()->after('candidate_email');

            $table->index(['source', 'upload_date']);
        });
    }

    public function down(): void
    {
        Schema::table('cv_analysis', function (Blueprint $table) {
            $table->dropIndex(['source', 'upload_date']);
            $table->dropColumn(['source', 'device_id', 'user_id', 'stored_file', 'profile', 'candidate_name', 'candidate_email', 'candidate_phone']);
        });
    }
};
