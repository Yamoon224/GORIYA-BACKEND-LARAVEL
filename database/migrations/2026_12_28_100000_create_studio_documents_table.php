<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('format', 20);
            $table->string('headline', 120)->default('');
            $table->text('story')->nullable();
            $table->string('theme', 12)->default('goriya');
            // Réalisations (portfolio), temps forts (présentation) ou structure (pitch).
            $table->json('items')->nullable();
            // Renseigné tant que l'aperçu est partagé par lien.
            $table->string('share_token', 64)->nullable()->unique();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['user_id', 'format']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_documents');
    }
};
