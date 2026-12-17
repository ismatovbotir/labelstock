<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-off for databases built before the migrations were consolidated (2026-12-14): the 27 old
 * migration names in the `migrations` table become the 10 short ones, so `migrate` doesn't try to
 * create existing tables. Runs only when the database already has the final schema. Idempotent.
 */
class RenameLegacyMigrations extends Command
{
    protected $signature = 'migrations:rename-legacy {--dry-run : Show what would change without writing}';

    protected $description = 'Replace the old (pre-consolidation) migration names with the short ones in the migrations table';

    /** Every migration file name before the consolidation, in run order. */
    public const LEGACY = [
        '0001_01_01_000000_create_users_table',
        '0001_01_01_000001_create_cache_table',
        '0001_01_01_000002_create_jobs_table',
        '2026_12_13_000100_create_sellers_table',
        '2026_12_13_000200_create_catalog_tables',
        '2026_12_13_000300_create_listings_tables',
        '2026_12_13_000400_add_translations_and_subscriptions',
        '2026_12_13_000500_create_quote_requests_and_telegram',
        '2026_12_13_000600_create_settings_and_telegram_linked_at',
        '2026_12_13_000700_shapes_without_size_and_label_layout',
        '2026_12_13_000800_add_outline_to_label_shapes',
        '2026_12_13_000900_add_sale_mode_to_categories',
        '2026_12_13_001000_add_requires_subscription_to_categories',
        '2026_12_13_001100_add_in_stock_to_listings',
        '2026_12_13_001200_add_verification_to_sellers',
        '2026_12_13_001300_add_logo_to_sellers',
        '2026_12_13_001400_add_active_until_to_listings',
        '2026_12_13_001500_turn_quote_requests_into_leads',
        '2026_12_13_001600_add_source_to_quote_requests',
        '2026_12_13_001700_create_gallery_images',
        '2026_12_13_001800_add_profile_to_sellers',
        '2026_12_14_000100_add_telegram_web_app',
        '2026_12_14_000200_create_news_table',
        '2026_12_14_000400_add_quick_offers',
        '2026_12_14_000500_relabel_stock_units',
        '2026_12_14_000600_add_unit_prices_and_packing_to_listings',
        '2026_12_14_000700_allow_multiple_values_per_attribute',
    ];

    /** The consolidated migrations that replace them. */
    public const CURRENT = [
        '0001_users', '0002_cache', '0003_jobs', '0004_sellers', '0005_catalog',
        '0006_listings', '0007_quote_requests', '0008_settings', '0009_gallery', '0010_news',
    ];

    /** Final schema: the columns each table must have before the names can be swapped. */
    private const COLUMNS = [
        'users' => ['id', 'name', 'email', 'email_verified_at', 'password', 'role', 'seller_id', 'locale', 'telegram_chat_id', 'telegram_linked_at', 'telegram_link_token', 'telegram_link_expires_at', 'remember_token', 'created_at', 'updated_at'],
        'password_reset_tokens' => ['email', 'token', 'created_at'],
        'sessions' => ['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity'],
        'cache' => ['key', 'value', 'expiration'],
        'cache_locks' => ['key', 'owner', 'expiration'],
        'jobs' => ['id', 'queue', 'payload', 'attempts', 'reserved_at', 'available_at', 'created_at'],
        'job_batches' => ['id', 'name', 'total_jobs', 'pending_jobs', 'failed_jobs', 'failed_job_ids', 'options', 'cancelled_at', 'created_at', 'finished_at'],
        'failed_jobs' => ['id', 'uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at'],
        'sellers' => ['id', 'name', 'slug', 'email', 'phone', 'mobile_phone', 'city', 'address', 'about', 'website', 'telegram', 'profile_completed_at', 'logo_path', 'inn', 'vat_payer', 'status', 'verified_at', 'verified_by', 'verification_note', 'trial_ends_at', 'paid_until', 'tg_bot_token', 'tg_bot_username', 'tg_bot_secret', 'tg_bot_connected_at', 'offer_token_hash', 'quick_offer', 'created_at', 'updated_at'],
        'subscription_payments' => ['id', 'seller_id', 'recorded_by', 'amount', 'currency', 'period_start', 'period_end', 'note', 'created_at', 'updated_at'],
        'categories' => ['id', 'parent_id', 'name', 'name_i18n', 'slug', 'listing_prefix', 'listing_prefix_i18n', 'is_primary', 'sale_mode', 'requires_subscription', 'is_active', 'access_level', 'sort', 'created_at', 'updated_at'],
        'label_shapes' => ['id', 'name', 'name_i18n', 'slug', 'type', 'width_mm', 'height_mm', 'corner_radius_mm', 'svg_path', 'outline', 'is_active', 'sort', 'created_at', 'updated_at'],
        'attributes' => ['id', 'category_id', 'name', 'name_i18n', 'code', 'type', 'unit', 'is_required', 'is_filterable', 'in_name', 'name_order', 'sort', 'created_at', 'updated_at'],
        'attribute_options' => ['id', 'attribute_id', 'value', 'value_i18n', 'sort', 'created_at', 'updated_at'],
        'listings' => ['id', 'seller_id', 'category_id', 'name', 'name_i18n', 'name_suffix', 'slug', 'status', 'rejection_reason', 'quantity', 'in_stock', 'unit', 'pcs_per_roll', 'rolls_per_box', 'pcs_per_box', 'boxes_per_carton', 'price', 'unit_prices', 'currency', 'price_on_request', 'description', 'specs', 'visibility', 'is_featured', 'featured_at', 'submitted_at', 'approved_at', 'active_until', 'reminded_at', 'created_at', 'updated_at'],
        'listing_attribute_values' => ['id', 'listing_id', 'attribute_id', 'attribute_option_id', 'label_shape_id', 'value_number', 'value_number_2', 'value_text'],
        'quote_requests' => ['id', 'listing_id', 'seller_id', 'buyer_name', 'buyer_company', 'buyer_phone', 'buyer_email', 'buyer_telegram_id', 'buyer_telegram_username', 'quantity', 'message', 'locale', 'source', 'source_ref', 'status', 'answered_at', 'status_changed_at', 'followed_up_at', 'created_at', 'updated_at'],
        'settings' => ['key', 'value', 'created_at', 'updated_at'],
        'gallery_images' => ['id', 'path', 'title', 'category_id', 'uploaded_by', 'created_at', 'updated_at'],
        'gallery_image_listing' => ['listing_id', 'gallery_image_id', 'position'],
        'news' => ['id', 'slug', 'title', 'title_i18n', 'excerpt', 'excerpt_i18n', 'body', 'body_i18n', 'image_path', 'is_active', 'published_at', 'author_id', 'created_at', 'updated_at'],
    ];

    public function handle(): int
    {
        $table = config('database.migrations.table', 'migrations');
        $table = is_array($table) ? ($table['table'] ?? 'migrations') : $table;

        if (! Schema::hasTable($table)) {
            $this->error("No `{$table}` table: this database was never migrated. Run `php artisan migrate` instead.");

            return self::FAILURE;
        }

        $recorded = DB::table($table)->pluck('migration')->all();
        $legacy = array_values(array_intersect(self::LEGACY, $recorded));

        if ($legacy === []) {
            $missing = array_diff(self::CURRENT, $recorded);
            $missing === []
                ? $this->info('Nothing to do: the migrations table already uses the short names.')
                : $this->info('Nothing to do: no old migration names recorded. Run `php artisan migrate` for the rest.');

            return self::SUCCESS;
        }

        $notRun = array_diff(self::LEGACY, $legacy);
        if ($notRun !== []) {
            $this->error('Refusing: these old migrations have not been run, so the schema is not final yet:');
            foreach ($notRun as $name) {
                $this->line("  - {$name}");
            }
            $this->line('Run them first with the previous code (or restore the database), then retry.');

            return self::FAILURE;
        }

        $problems = $this->schemaProblems();
        if ($problems !== []) {
            $this->error('Refusing: the database does not have the final schema:');
            foreach ($problems as $problem) {
                $this->line("  - {$problem}");
            }

            return self::FAILURE;
        }

        $batch = (int) DB::table($table)->whereIn('migration', $legacy)->max('batch');
        $insert = array_values(array_diff(self::CURRENT, $recorded));

        $this->line(sprintf('Removing %d old name(s), adding %d short name(s) in batch %d:', count($legacy), count($insert), $batch));
        foreach ($legacy as $name) {
            $this->line("  - {$name}");
        }
        foreach ($insert as $name) {
            $this->line("  + {$name}");
        }

        if ($this->option('dry-run')) {
            $this->warn('Dry run: nothing written.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($table, $legacy, $insert, $batch) {
            DB::table($table)->whereIn('migration', $legacy)->delete();
            DB::table($table)->insert(array_map(fn (string $name) => ['migration' => $name, 'batch' => $batch], $insert));
        });

        $this->info('Done. `php artisan migrate:status` now lists the short names.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function schemaProblems(): array
    {
        $problems = [];
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                $problems[] = "table `{$table}` is missing";

                continue;
            }
            $missing = array_diff($columns, Schema::getColumnListing($table));
            if ($missing !== []) {
                $problems[] = "`{$table}` lacks: ".implode(', ', $missing);
            }
        }

        // The last schema migration turned the (listing_id, attribute_id) unique key into a plain index.
        if (Schema::hasTable('listing_attribute_values')) {
            foreach (Schema::getIndexes('listing_attribute_values') as $index) {
                if ($index['unique'] && ! $index['primary'] && $index['columns'] === ['listing_id', 'attribute_id']) {
                    $problems[] = '`listing_attribute_values` still has the unique (listing_id, attribute_id) key';
                }
            }
        }

        return $problems;
    }
}
