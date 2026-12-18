<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Services\ListingService;
use App\Support\SealDrawing;
use Tests\Feature\Admin\AdminTestCase;

/** Security seal (VOID) labels get a third picture: the seal as applied and after peeling (2026-12-18). */
class SealDesignTest extends AdminTestCase
{
    public function test_seal_labels_show_the_seal_design_and_plain_labels_do_not(): void
    {
        $seal = Category::where('slug', 'security-seal-labels-void')->firstOrFail();
        $fields = $seal->fieldAttributes();
        $opt = fn (string $code, string $en) => [$fields->firstWhere('code', $code)->id => $fields->firstWhere('code', $code)->options->first(fn ($o) => $o->t('value', 'en') === $en)->id];
        $values = $this->labelValues() + $opt('seal_type', 'VOID, no residue') + $opt('seal_pattern', '"OPENED" text') + $opt('seal_color', 'Red') + $opt('seal_numbering', 'Barcode / QR');

        $drawing = SealDrawing::build($fields, $values, 50, 30, false);
        $this->assertSame(['clean', 'opened', 'red', 'code'], [$drawing['kind'], $drawing['pattern'], $drawing['color'], $drawing['numbering']]);
        $this->assertNull(SealDrawing::build($this->labels->fieldAttributes(), $this->labelValues(), 50, 30, false));

        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, ['category_id' => $seal->id, 'quantity' => 10, 'unit' => 'rolls', 'price' => 50000], $values);
        $service->approve($listing);
        $this->get(lroute('listings.show', $listing->fresh()->slug))->assertOk()->assertSee('seal-design', false)->assertSee('OPENED');
        $listing->refresh();
        if ($listing->item?->isApproved()) {
            $this->get(lroute('items.show', $listing->item->slug))->assertOk()->assertSee('seal-design', false);
        }
    }
}
