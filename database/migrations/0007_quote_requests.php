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

        // Telegram audience (2026-12-18): every bot (the LabelStock bot and each seller's own bot), every Telegram person who
        // wrote to one or opened its web app, and who is in which bot. A bot can only message people who started it.
        Schema::create('telegram_bots', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10);                        // main (LabelStock, keys in .env) / seller
            $table->foreignId('seller_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('username', 64)->nullable()->unique();
            $table->unsignedBigInteger('telegram_id')->nullable();
            $table->text('token')->nullable();                 // seller bots, encrypted; null once disconnected
            $table->string('secret', 64)->nullable();          // seller bots' webhook secret
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();  // kept for its history and audience
            $table->timestamps();
            $table->index(['kind', 'seller_id']);
        });

        Schema::create('telegram_users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('telegram_id')->unique();
            $table->string('username', 64)->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('language_code', 10)->nullable();   // Telegram's
            $table->string('locale', 5)->nullable();           // chosen in the bot / at registration
            // A buyer registered in the LabelStock bot (shared their phone): the request form comes filled in.
            $table->string('name', 100)->nullable();
            $table->string('phone', 30)->nullable()->index();
            $table->string('company', 120)->nullable();
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('telegram_bot_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_bot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('telegram_user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at')->nullable();       // wrote to the bot: it may message them
            $table->string('start_param', 64)->nullable();     // the first /start parameter (which QR / link)
            $table->timestamp('app_opened_at')->nullable();    // last time they opened its web app
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('blocked_at')->nullable();       // blocked the bot (403 / my_chat_member "kicked")
            $table->unsignedInteger('messages')->default(0);   // messages and button presses received
            $table->timestamps();
            $table->unique(['telegram_bot_id', 'telegram_user_id']);
            $table->index(['telegram_bot_id', 'last_seen_at']);
        });

        // Every message a bot sends (2026-12-18), for monitoring: sent / failed / blocked. Kept 30 days.
        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('telegram_bot_id')->nullable()->constrained()->nullOnDelete();
            $table->string('chat_id', 32)->index();
            $table->text('text');
            $table->string('status', 10);                      // sent / failed / blocked
            $table->unsignedBigInteger('message_id')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('created_at')->nullable()->index();
            $table->index(['status', 'created_at']);
        });

        // Questions written to the bot and the AI's answers (2026-12-18): limits, cost and what to teach it next.
        Schema::create('bot_questions', function (Blueprint $table) {
            $table->id();
            $table->string('chat_id', 32)->index();
            $table->string('role', 10);                       // seller / buyer / guest
            $table->string('locale', 5);
            $table->text('question');
            $table->text('answer')->nullable();
            $table->string('status', 12);                     // answered / failed / limited / off
            $table->json('searches')->nullable();             // what it looked up in the catalog
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cached_tokens')->default(0);
            $table->string('error')->nullable();
            $table->timestamps();
            $table->index('created_at');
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
        Schema::dropIfExists('telegram_messages');
        Schema::dropIfExists('telegram_bot_users');
        Schema::dropIfExists('telegram_users');
        Schema::dropIfExists('telegram_bots');
        Schema::dropIfExists('bot_questions');
        Schema::dropIfExists('quote_requests');
    }
};
