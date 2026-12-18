<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Livewire\Storefront\BatchFeedbackForm;
use App\Models\BatchFeedback;
use App\Models\Listing;
use App\Notifications\BatchFeedbackReceived;
use App\Services\ListingService;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

/** The QR code on a box label opens the batch with a feedback form; feedback goes privately to the seller. */
class BatchFeedbackTest extends AdminTestCase
{
    private function batch(bool $approve = true): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'Q', 'quantity' => 10, 'unit' => 'rolls', 'price' => 1000,
        ], $this->labelValues());
        if ($approve) {
            $service->approve($listing);
        }

        return $listing->fresh();
    }

    public function test_the_qr_code_opens_the_batch_page_with_the_form(): void
    {
        $listing = $this->batch();
        $this->get(route('batch.feedback', ['ulid' => strtolower($listing->ulid), 'box' => 3]))
            ->assertRedirect(lroute('listings.show', $listing->slug).'?feedback=1&box=3');

        $this->get(lroute('listings.show', $listing->slug).'?feedback=1&box=3')->assertOk()
            ->assertSee('class="fb-modal"', false)->assertSee(__('Leave feedback about this batch'))->assertSee(__('Box').' 3');
        $this->get(lroute('listings.show', $listing->slug))->assertOk()->assertDontSee('class="fb-modal"', false);
    }

    public function test_a_batch_that_is_not_live_still_takes_feedback(): void
    {
        $draft = $this->batch(approve: false);
        $this->get(route('batch.feedback', ['ulid' => $draft->ulid, 'box' => 2]))->assertOk()
            ->assertSee($draft->t('name'))->assertSee(__('Send feedback'))->assertSee('noindex', false);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $draft->ulid);
        $this->get('/batch/999999')->assertNotFound();
        $this->get('/batch/'.\Illuminate\Support\Str::ulid())->assertNotFound();
    }

    public function test_feedback_goes_to_the_seller_privately(): void
    {
        Notification::fake();
        $listing = $this->batch();
        $this->seller->forceFill(['telegram_chat_id' => '555'])->save();

        Livewire::test(BatchFeedbackForm::class, ['listing' => $listing, 'box' => 4])
            ->call('submit')->assertHasErrors(['message' => 'required', 'phone' => 'required'])
            ->set('phone', 'call me')->set('message', 'ok')->call('submit')->assertHasErrors(['phone', 'message'])
            ->call('rate', 4)->set('message', 'Two rolls were wound inside out.')->set('phone', '+998 90 111 22 33')
            ->call('submit')->assertHasNoErrors()->assertSet('sent', true)->assertSee(__('Thank you!'));

        $f = BatchFeedback::sole();
        $this->assertSame([$listing->id, $this->seller->seller_id, 4, 4], [$f->listing_id, $f->seller_id, $f->box, $f->rating]);
        Notification::assertSentTo($this->seller, BatchFeedbackReceived::class, function ($n) {
            $text = $n->toTelegram($this->seller)['text'];

            return str_contains($text, 'wound inside out') && str_contains($text, '+998 90 111 22 33') && str_contains($text, '★★★★☆');
        });

        // The seller sees it in the cabinet; it is not on the public page.
        $this->actingAs($this->seller)->get(route('admin.quotes'))->assertSee('wound inside out')->assertSee('+998 90 111 22 33');
        auth()->logout();
        $this->get(lroute('listings.show', $listing->slug))->assertDontSee('wound inside out');
    }

    public function test_the_honeypot_stores_nothing(): void
    {
        $listing = $this->batch();
        Livewire::test(BatchFeedbackForm::class, ['listing' => $listing])
            ->set('message', 'Buy cheap stuff')->set('phone', '+998 90 000 00 00')->set('website', 'spam.example')
            ->call('submit')->assertSet('sent', true);
        $this->assertSame(0, BatchFeedback::count());
    }
}
