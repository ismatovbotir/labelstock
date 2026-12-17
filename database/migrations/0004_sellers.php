<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique(); // permanent public id for links (/tg/shop/{ulid})
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile_phone', 20)->nullable();
            $table->string('city')->nullable();
            // Company profile, filled in after sign-up; until profile_completed_at only Welcome and Company open.
            $table->string('address', 255)->nullable();
            $table->text('about')->nullable();
            $table->string('website', 255)->nullable();
            $table->string('brand', 80)->nullable(); // own brand: producer on labels/paper/ribbons when none is chosen
            $table->string('telegram', 64)->nullable();
            $table->timestamp('profile_completed_at')->nullable();
            $table->string('logo_path')->nullable(); // public disk, uploaded once verified
            // Verification by the super admin: INN (9 digits) or PINFL (14), VAT payer or not.
            $table->string('inn', 14)->nullable()->index();
            $table->boolean('vat_payer')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|verified|blocked
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('verification_note', 500)->nullable();
            // Subscription: one free month, then paid monthly (paid categories only).
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('paid_until')->nullable()->index();
            // Seller's own Telegram bot (token encrypted); it only opens this seller's web app.
            $table->text('tg_bot_token')->nullable();
            $table->string('tg_bot_username', 64)->nullable()->unique();
            $table->string('tg_bot_secret', 64)->nullable();
            $table->timestamp('tg_bot_connected_at')->nullable();
            // Quick offer: managed through a private link; only the SHA-256 of its token is stored.
            $table->string('offer_token_hash', 64)->nullable()->unique();
            $table->boolean('quick_offer')->default(false);
            $table->timestamps();
        });

        // Added here, not in 0001_users: users and sellers reference each other.
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['seller_id']);
        });
        // Separate step: SQLite rebuilds the table to drop the foreign key first.
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('seller_id');
        });

        Schema::dropIfExists('sellers');
    }
};
