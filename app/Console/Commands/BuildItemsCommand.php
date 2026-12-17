<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Listing;
use App\Services\ItemCatalog;
use Illuminate\Console\Command;

/**
 * Put every label batch under its global item (found or created from its item values). Safe to run again; run it
 * after changing which parameters are item parameters. Items of approved batches are approved.
 */
class BuildItemsCommand extends Command
{
    protected $signature = 'items:build';

    protected $description = 'Group label batches into global items by their item parameters';

    public function handle(ItemCatalog $items): int
    {
        $categoryIds = Category::with('parent')->get()->filter->usesItems()->pluck('id');
        $done = 0;
        Listing::whereIn('category_id', $categoryIds)->with(['category.parent', 'values.attribute'])->orderBy('id')
            ->each(function (Listing $listing) use ($items, &$done): void {
                $item = $items->assign($listing, $listing->formValues());
                if ($item && $listing->status->value === 'approved') {
                    $items->approve($item);
                }
                $done++;
            });
        $this->info("{$done} batches grouped into ".\App\Models\Item::count().' items.');

        return self::SUCCESS;
    }
}
