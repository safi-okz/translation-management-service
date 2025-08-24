<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->string('key')->comment('Translation key (e.g., welcome.message)');
            $table->text('value')->comment('Translated text');
            $table->foreignId('locale_id')->constrained('locales')->onDelete('cascade');
            $table->string('namespace')->default('default')->comment('Translation namespace');
            $table->boolean('is_active')->default(true)->comment('Whether the translation is active');
            $table->timestamps();

            // Performance indexes
            $table->index(['key', 'locale_id', 'namespace']);
            $table->index(['locale_id', 'is_active']);
            $table->index(['key', 'is_active']);
            $table->index(['namespace', 'is_active']);

            // Unique constraint to prevent duplicate translations
            $table->unique(['key', 'locale_id', 'namespace'], 'translations_unique_key_locale_namespace');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
