<?php

namespace Tests\Feature;

use App\Console\Commands\RenameLegacyMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RenameLegacyMigrationsTest extends TestCase
{
    use RefreshDatabase;

    /** Make the migrations table look like a database built before the consolidation. */
    private function recordLegacyNames(array $names): void
    {
        DB::table('migrations')->delete();
        foreach ($names as $i => $name) {
            DB::table('migrations')->insert(['migration' => $name, 'batch' => $i < 3 ? 1 : 4]);
        }
    }

    public function test_it_swaps_old_names_for_short_ones_and_is_idempotent(): void
    {
        $this->recordLegacyNames(RenameLegacyMigrations::LEGACY);

        $this->artisan('migrations:rename-legacy')->assertSuccessful();

        $rows = DB::table('migrations')->orderBy('migration')->get();
        $this->assertSame(RenameLegacyMigrations::CURRENT, $rows->pluck('migration')->all());
        $this->assertSame([4], $rows->pluck('batch')->unique()->values()->all());

        $this->artisan('migrations:rename-legacy')
            ->expectsOutputToContain('Nothing to do')
            ->assertSuccessful();
        $this->assertSame(10, DB::table('migrations')->count());
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->recordLegacyNames(RenameLegacyMigrations::LEGACY);

        $this->artisan('migrations:rename-legacy', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame(27, DB::table('migrations')->count());
    }

    public function test_it_refuses_when_old_migrations_are_still_pending(): void
    {
        $this->recordLegacyNames(array_slice(RenameLegacyMigrations::LEGACY, 0, 20));

        $this->artisan('migrations:rename-legacy')
            ->expectsOutputToContain('Refusing')
            ->assertFailed();

        $this->assertSame(20, DB::table('migrations')->count());
    }
}
