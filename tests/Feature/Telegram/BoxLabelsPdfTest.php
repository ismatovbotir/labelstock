<?php

declare(strict_types=1);

namespace Tests\Feature\Telegram;

use App\Models\Listing;
use App\Notifications\ListingReviewed;
use App\Services\ListingService;
use App\Support\BoxLabelsPdf;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Admin\AdminTestCase;

/** Approved roll goods: "Box labels PDF" in the bot → made on the server, sent as a file, file_id kept, file deleted. */
class BoxLabelsPdfTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.telegram.bot_token' => '987654321:AAHlabelStockMainBotToken_tests_xyz', 'services.telegram.bot_username' => 'labelstock_test_bot']);
        $this->seller->forceFill(['telegram_chat_id' => '4242', 'locale' => 'ru'])->save();
    }

    private function approved(): Listing
    {
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, [
            'category_id' => $this->labels->id, 'name_suffix' => 'PDF', 'quantity' => 30, 'unit' => 'rolls', 'price' => 30000, 'rolls_per_box' => 12,
        ], $this->labelValues());
        $service->approve($listing);

        return $listing->fresh();
    }

    private function press(Listing $listing, string $chat = '4242')
    {
        return $this->postJson(\App\Support\TelegramWebhook::path(), ['update_id' => 1, 'callback_query' => ['id' => 'cb1', 'from' => ['id' => (int) $chat],
            'data' => 'boxpdf:'.$listing->id, 'message' => ['message_id' => 9, 'chat' => ['id' => (int) $chat]]]],
            ['X-Telegram-Bot-Api-Secret-Token' => \App\Support\TelegramWebhook::key()]);
    }

    public function test_the_approval_message_has_the_box_labels_button(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $listing = $this->approved();

        $buttons = collect((new ListingReviewed($listing))->toTelegram($this->seller)['buttons'])->flatten(1);
        $this->assertTrue($buttons->contains('callback_data', 'boxpdf:'.$listing->id));
    }

    public function test_the_pdf_is_made_sent_kept_by_file_id_and_deleted(): void
    {
        $uploads = 0;
        $resent = null;
        Http::fake(function (Request $request) use (&$uploads, &$resent) {
            if (str_ends_with($request->url(), '/sendDocument')) {
                if ($request->isMultipart()) {
                    $uploads++;
                    $this->assertStringStartsWith('%PDF', (string) collect($request->data())->firstWhere('name', 'document')['contents']);
                } else {
                    $resent = $request['document'];
                }

                return Http::response(['ok' => true, 'result' => ['message_id' => 50, 'document' => ['file_id' => 'FILE-123']]]);
            }

            return Http::response(['ok' => true, 'result' => ['message_id' => 1]]);
        });
        $listing = $this->approved();

        $this->press($listing)->assertOk();
        $listing->refresh();
        $this->assertSame(1, $uploads);
        $this->assertSame('FILE-123', $listing->box_labels_file_id);
        $this->assertNotNull($listing->box_labels_key);
        $this->assertFileDoesNotExist(BoxLabelsPdf::path($listing, 'ru')); // not kept on the server

        // Pressed again later: Telegram's copy is sent again, nothing is made.
        cache()->flush();
        $this->press($listing)->assertOk();
        $this->assertSame(1, $uploads);
        $this->assertSame('FILE-123', $resent);

        // The batch changed (more boxes): a new PDF is made.
        cache()->flush();
        $listing->forceFill(['quantity' => 60])->save();
        $this->press($listing)->assertOk();
        $this->assertSame(2, $uploads);
    }

    public function test_only_the_batch_owner_gets_it(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $listing = $this->approved();

        $this->press($listing, '5555')->assertOk();
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/sendDocument'));
        $this->assertNull($listing->fresh()->box_labels_file_id);
    }

    public function test_boxes_follow_the_packing(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $labels = BoxLabelsPdf::labels($this->approved()); // 30 rolls, 12 a box

        $this->assertCount(3, $labels);
        $this->assertTrue($labels[2]['part']); // the last box holds 6
    }
}
