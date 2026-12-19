<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Global items (labels): one per set of item-parameter values, shared by every seller's batches.
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->char('key', 40);                 // sha1 of the item values
            $table->json('values');                  // attribute code => normalized value (strings)
            $table->string('name');
            $table->json('name_i18n')->nullable();
            $table->string('slug')->unique();
            $table->string('status', 20)->default('pending')->index(); // pending (new, reviewed with its first batch) | approved
            $table->foreignId('created_by_seller_id')->nullable()->constrained('sellers')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['category_id', 'key']);
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->unique(); // batch number: printed on box labels, in their QR link (/batch/{ulid})
            $table->foreignId('seller_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete(); // labels: the global item this batch is a lot of
            $table->string('name');
            $table->json('name_i18n')->nullable();
            $table->string('name_suffix', 60)->nullable();
            $table->string('class_code', 17)->nullable();   // soliq.uz MXIK / ИКПУ (17 digits)
            $table->string('package_code', 20)->nullable(); // soliq.uz package code
            $table->string('erp_code', 64)->nullable(); // the seller's own code in their ERP / 1C / accounting; never shown to buyers
            $table->string('slug')->unique();
            $table->string('status', 20)->default('draft'); // draft|pending|approved|rejected|sold|expired
            $table->string('rejection_reason')->nullable();
            $table->unsignedInteger('quantity');
            $table->boolean('in_stock')->default(true); // quantity 0 = out of stock
            $table->string('unit', 20)->default('rolls'); // per top-level category, see config('labelstock.units')
            // Roll goods: the smallest amount a buyer can take (roll / box / batch), App\Support\SellTerms.
            $table->string('sell_by', 10)->nullable();
            // Optional packing; lets the form suggest prices for the other units.
            $table->unsignedInteger('pcs_per_roll')->nullable();
            $table->unsignedInteger('rolls_per_box')->nullable();
            $table->unsignedInteger('pcs_per_box')->nullable();
            $table->unsignedInteger('boxes_per_carton')->nullable();
            $table->decimal('price', 14, 2)->nullable(); // per one unit of the batch
            $table->json('unit_prices')->nullable(); // seller's own prices for other units
            $table->string('currency', 3)->default('UZS');
            $table->boolean('price_on_request')->default(false);
            $table->text('description')->nullable();
            $table->json('specs')->nullable(); // descriptive, non-filterable specs
            $table->string('visibility', 20)->nullable(); // monetization seam: null = public
            $table->boolean('is_featured')->default(false);
            $table->timestamp('featured_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            // Label batches are published for one month; reminded_at = "ends soon" reminder sent.
            $table->timestamp('active_until')->nullable()->index();
            $table->timestamp('reminded_at')->nullable();
            // Box labels PDF made on the server and sent in Telegram (2026-12-19): Telegram's file_id (sent again without
            // making it anew) and the key of what it shows (name, boxes, packing, language; a change makes a new one).
            $table->string('box_labels_file_id', 200)->nullable();
            $table->char('box_labels_key', 40)->nullable();
            $table->timestamps();
            $table->index(['category_id', 'status']);
            $table->index(['seller_id', 'status']);
        });

        // Filterable specs, indexed for faceted search. One row per listing+attribute, except
        // multiple-choice attributes: one row per chosen option (so no unique key).
        Schema::create('listing_attribute_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attribute_option_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('label_shape_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('value_number', 14, 3)->nullable();
            $table->decimal('value_number_2', 14, 3)->nullable(); // "size": width in value_number, height here
            $table->string('value_text')->nullable();
            $table->index(['listing_id', 'attribute_id']);
            $table->index(['attribute_id', 'attribute_option_id']);
            $table->index(['attribute_id', 'value_number']);
            $table->index(['attribute_id', 'label_shape_id']);
            $table->index(['attribute_id', 'value_number', 'value_number_2'], 'lav_attribute_size_index');
        });

        // Spare parts (2026-12-18): which device models an accessory listing fits, confirmed by the super admin.
        // A model = brand + model of a printer / PDA / scanner (kept as text, so it outlives the device listings).
        Schema::create('part_fits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();     // the accessory
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();    // printers / pdas / scanners
            $table->string('brand', 60);
            $table->string('model', 80);
            $table->string('model_key', 150)->index();                            // DeviceModels::key()
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['listing_id', 'model_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_fits');
        Schema::dropIfExists('listing_attribute_values');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('items');
    }
};
