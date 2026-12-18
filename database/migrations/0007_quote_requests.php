<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Buyer -> seller "request a quote" (no cart / payments at launch), followed up as a lead.
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->string('buyer_name', 100);
            $table->string('buyer_company', 120)->nullable();
            $table->string('buyer_phone', 30);
            $table->string('buyer_email')->nullable();
            // Set when the request came from a signed Telegram web app.
            $table->unsignedBigInteger('buyer_telegram_id')->nullable();
            $table->string('buyer_telegram_username', 64)->nullable();
            $table->unsignedInteger('quantity');
            // Unit of the quantity: rolls / boxes / batch (the seller's sell terms, App\Support\SellTerms), else the listing's unit.
            $table->string('unit', 20)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 5); // buyer's site language
            // website | LabelStock bot web app | seller's own bot (source_ref = @username)
            $table->string('source', 20)->default('website');
            $table->string('source_ref', 64)->nullable();
            $table->string('status', 20)->default('new'); // new|in_progress|agreed|cancelled
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('followed_up_at')->nullable(); // last Telegram follow-up of an open lead
            $table->timestamps();
            $table->index(['seller_id', 'status']);
        });

        // Feedback a buyer leaves after scanning the QR code on a box label (2026-12-18). Private to the seller.
        Schema::create('batch_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('box')->nullable();          // the box number on the scanned label
            $table->unsignedTinyInteger('rating')->nullable();   // 1–5 stars, optional
            $table->text('message');
            $table->string('phone', 30);
            $table->string('locale', 5)->default('uz');
            $table->timestamps();
            $table->index(['seller_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_feedback');
        Schema::dropIfExists('quote_requests');
    }
};
