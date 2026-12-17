<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Site news and banners written by the super admin. Base columns = Uzbek; other languages in *_i18n JSON. */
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

        // Banners the super admin designs (home page for now): a promo, a brand or a seller. Drawn from a template
        // (theme colours, texts in 4 languages, optional picture/logo) or an uploaded picture (desktop + phone).
        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('placement', 20)->default('home');
            $table->string('kind', 12)->default('promo'); // promo | brand | seller
            $table->string('design', 12)->default('template'); // template | image
            $table->string('theme', 12)->default('ink'); // ink | accent | paper | blue | custom
            $table->string('bg_color', 7)->nullable();
            $table->string('fg_color', 7)->nullable();
            $table->string('accent_color', 7)->nullable();
            $table->string('title', 160);
            $table->json('title_i18n')->nullable();
            $table->string('text', 300)->nullable();
            $table->json('text_i18n')->nullable();
            $table->string('button', 40)->nullable();
            $table->json('button_i18n')->nullable();
            $table->string('url', 500)->nullable();
            $table->foreignId('seller_id')->nullable()->constrained('sellers')->nullOnDelete();
            $table->foreignId('brand_option_id')->nullable()->constrained('attribute_options')->nullOnDelete();
            $table->string('image_path')->nullable();
            $table->string('image_mobile_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->timestamps();
            $table->index(['placement', 'is_active', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('news_images');
        Schema::dropIfExists('news');
    }
};
