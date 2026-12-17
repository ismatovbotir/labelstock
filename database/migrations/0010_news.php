<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Site news written by the super admin. Base columns = Uzbek; other languages in *_i18n JSON. */
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->json('title_i18n')->nullable();
            $table->string('excerpt', 300)->nullable();
            $table->json('excerpt_i18n')->nullable();
            $table->text('body');
            $table->json('body_i18n')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'published_at']);
        });

        // Pictures for the [[image:key|caption]] placeholders in a news body: one file per key, shared by every language.
        Schema::create('news_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('path');
            $table->timestamps();
            $table->unique(['news_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_images');
        Schema::dropIfExists('news');
    }
};
