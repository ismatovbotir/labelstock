<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The site's own statistics: pages opened by people (no bots) and what they searched for. No IP addresses, no cookies. */
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('visitor', 16);                         // daily hash of IP + browser: can't be followed from day to day
            $table->string('channel', 10)->default('web');         // web | telegram (web app)
            $table->string('page', 12);                            // home, catalog, category, listing, item, news, article, about, contacts, sell
            $table->unsignedBigInteger('subject_id')->nullable();  // the listing, item, category or article
            $table->unsignedBigInteger('category_id')->nullable(); // category of the listing / item, or the category page itself
            $table->string('locale', 5);
            $table->string('source', 60)->nullable();              // where the visit came from; null = another page of the site
            $table->string('device', 10);                          // phone | computer
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['page', 'subject_id', 'created_at']);
        });

        Schema::create('site_searches', function (Blueprint $table) {
            $table->id();
            $table->string('visitor', 16);
            $table->string('channel', 10)->default('web');
            $table->string('term', 100);
            $table->unsignedInteger('results')->nullable();        // null = other filters were on, so the number says nothing about the words
            $table->string('locale', 5);
            $table->timestamps();
            $table->index(['visitor', 'updated_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_searches');
        Schema::dropIfExists('page_views');
    }
};
