<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog structure. Translations: base column = default locale (uz); others in *_i18n JSON
 * ({"en":..,"ru":..,"zh":..}).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->json('name_i18n')->nullable();
            $table->string('slug')->unique();
            $table->string('listing_prefix')->nullable(); // first word(s) of generated listing names, e.g. "Label"
            $table->json('listing_prefix_i18n')->nullable();
            // Off = listing names start with the first name part, no category word (accessories: "Battery · DT50", 2026-12-18).
            $table->boolean('prefix_in_name')->default(true);
            $table->boolean('is_primary')->default(false); // labels = main product
            // stock = surplus lots (labels), sale = regular sale. Sub-categories follow their parent.
            $table->string('sale_mode', 10)->default('sale');
            // Free vs paid categories (seller subscription). Sub-categories follow their parent.
            $table->boolean('requires_subscription')->default(true);
            // Items: listings are batches of global items (labels). Sub-categories follow their parent.
            $table->boolean('uses_items')->default(false);
            // soliq.uz class code (MXIK, 17 digits) new listings start with; a sub-category without one uses its parent's.
            $table->string('default_class_code', 17)->nullable();
            $table->string('default_package_code', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('access_level', 20)->nullable(); // monetization seam: null = public
            $table->unsignedInteger('sort')->default(0);
            // SEO (super admin → SEO): own title / description for search results and an intro on the category page.
            $table->string('seo_title')->nullable();
            $table->json('seo_title_i18n')->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->json('seo_description_i18n')->nullable();
            $table->text('seo_intro')->nullable();
            $table->json('seo_intro_i18n')->nullable();
            $table->timestamps();
        });

        // A shape is only the form; the size is on each listing.
        Schema::create('label_shapes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('name_i18n')->nullable();
            $table->string('slug')->unique();
            $table->string('type', 20); // rectangle|rounded|circle|oval|custom
            $table->decimal('width_mm', 8, 2)->nullable();
            $table->decimal('height_mm', 8, 2)->nullable();
            $table->decimal('corner_radius_mm', 8, 2)->nullable();
            $table->text('svg_path')->nullable(); // custom die-cut outline, viewBox = 0 0 width height (mm)
            $table->json('outline')->nullable(); // editable outline (points, corner radii, holes); svg_path is built from it
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('name_i18n')->nullable();
            $table->string('code');
            $table->string('type', 20); // select|multiselect|number|text|shape|size
            $table->string('unit', 20)->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_filterable')->default(true);
            $table->boolean('in_name')->default(false);
            $table->string('role', 10)->default('batch'); // item = identifies the global item; batch = this lot only
            $table->unsignedTinyInteger('form_step')->nullable(); // seller's form step: 1 what is it, 2 details; null = automatic
            $table->json('default_value')->nullable();            // value new listing forms start with (option id, ids, number, text)
            $table->unsignedTinyInteger('name_order')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['category_id', 'code']);
        });

        Schema::create('attribute_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->string('value');
            $table->json('value_i18n')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // "Goes well with": on a listing of one category (optionally only with one option, e.g. material = thermal
        // transfer) show listings of another category (optionally only with one option, e.g. print method = TT).
        Schema::create('category_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('when_option_id')->nullable()->constrained('attribute_options')->cascadeOnDelete();
            $table->foreignId('target_category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('target_option_id')->nullable()->constrained('attribute_options')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_links');
        Schema::dropIfExists('attribute_options');
        Schema::dropIfExists('attributes');
        Schema::dropIfExists('label_shapes');
        Schema::dropIfExists('categories');
    }
};
