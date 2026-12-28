<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('call_sessions', function (Blueprint $table) {
            // Code court à dicter ou saisir pour rejoindre la réunion.
            $table->string('code', 12)->nullable()->unique();
            // Faux par défaut : les entretiens planifiés ailleurs restent en entrée libre.
            $table->boolean('waiting_room')->default(false);
            $table->boolean('locked')->default(false);
        });

        foreach (DB::table('call_sessions')->whereNull('code')->pluck('id') as $id) {
            do {
                $code = (string) random_int(100_000_000, 999_999_999);
            } while (DB::table('call_sessions')->where('code', $code)->exists());
            DB::table('call_sessions')->where('id', $id)->update(['code' => $code]);
        }

        Schema::create('call_admissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('call_session_id')->constrained('call_sessions')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['call_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_admissions');
        Schema::table('call_sessions', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'waiting_room', 'locked']);
        });
    }
};
