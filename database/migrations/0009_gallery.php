<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Site image gallery, kept by the super admin. Items in sale-mode categories (printers, PDAs…)
     * get their pictures only from here, so the same model from different resellers shares one photo.
     */
    public function up(): void
    {
        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->string('title', 150);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('gallery_image_listing', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gallery_image_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['listing_id', 'gallery_image_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_image_listing');
        Schema::dropIfExists('gallery_images');
    }
};
