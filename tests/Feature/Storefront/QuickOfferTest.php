<?php

namespace Tests\Feature\Storefront;

use App\Enums\ListingStatus;
use App\Livewire\Storefront\OfferStatus;
use App\Livewire\Storefront\QuickSell;
use App\Models\Seller;
use App\Models\User;
use App\Notifications\QuickOfferLink;
use App\Services\ListingService;
use App\Services\QuickOffer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Feature\Admin\AdminTestCase;

class QuickOfferTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.hippo' => ['url' => null, 'username' => null, 'password' => null],
            'services.telegram.bot_token' => 'TEST:TOKEN',
            'services.telegram.bot_username' => 'labelstock_test_bot',
            'services.telegram.webhook_secret' => 'hook-secret',
        ]);
        RateLimiter::clear('quick-sell:127.0.0.1');
    }

    private function line(array $over = []): array
    {
        $a = fn (string $code) => $this->labels->attributes->firstWhere('code', $code);

        return $over + [
            'category' => (string) $this->labels->id,
            'values' => [$a('size')->id => ['w' => '58', 'h' => '40'], $a('core')->id => (string) $a('core')->options[2]->id, $a('material')->id => (string) $a('material')->options[0]->id,
                $a('label_color')->id => (string) $a('label_color')->options->first(fn ($o) => $o->t('value', 'en') === 'White')->id,
                $a('adhesive')->id => (string) $a('adhesive')->options->first(fn ($o) => $o->t('value', 'en') === 'Permanent')->id,
                $a('liner')->id => (string) $a('liner')->options->first(fn ($o) => $o->t('value', 'en') === 'Glassine')->id,
                $a('winding')->id => (string) $a('winding')->options->first(fn ($o) => str_starts_with($o->t('value', 'en'), 'Outside'))->id],
            'quantity' => '12', 'unit' => 'rolls', 'per_roll' => '', 'per_box' => '', 'price' => '600000', 'note' => '',
        ];
    }

    private function sized(string $w, string $h, array $over = []): array
    {
        $line = $this->line($over);
        $line['values'][$this->labels->attributes->firstWhere('code', 'size')->id] = ['w' => $w, 'h' => $h];

        return $line;
    }

    private function submit(array $lines)
    {
        return Livewire::test(QuickSell::class)
            ->set('lines', $lines)
            ->set('step', 2)
            ->set('inn', '305123456')->set('company', 'Oqtepa Foods')
            ->set('name', 'Aziz')->set('phone', '+998 90 111 22 33')->set('email', 'Aziz@Example.uz')
            ->call('submit');
    }


    public function test_one_form_creates_login_company_and_pending_batches(): void
    {
        Notification::fake();
        $page = $this->submit([$this->line(), $this->sized('100', '150', ['price' => '540000'])]);

        $seller = Seller::where('inn', '305123456')->firstOrFail();
        $user = User::where('email', 'aziz@example.uz')->firstOrFail();
        $this->assertTrue($seller->quick_offer);
        $this->assertSame('pending', $seller->status);
        $this->assertSame($seller->id, $user->seller_id);
        $this->assertNotEmpty($user->password); // generated in the background, never shown
        $this->assertCount(2, $seller->listings);
        $this->assertTrue($seller->listings->every(fn ($l) => $l->status === ListingStatus::Pending));
        $this->assertStringContainsString('100', $seller->listings->firstWhere('price', 45000)->name); // 540 000 for 12 rolls
        $this->assertTrue($seller->listings->every(fn ($l) => ! $l->price_on_request));

        Notification::assertSentTo($user, QuickOfferLink::class, function ($n) use ($page, $seller) {
            // Step 3 on the same page: the offer link and a one-time Telegram link for this login.
            $page->assertSet('step', 3)->assertSet('offerToken', $n->token)
                ->assertSee(route('offer.show', $n->token), false)
                ->assertSee('t.me/labelstock_test_bot?start=', false);

            return QuickOffer::find($n->token)?->is($seller);
        });
        $this->assertNotNull($user->fresh()->telegram_link_token);
    }

    public function test_the_last_step_prints_a_label_for_every_box_with_the_offer_link_as_key(): void
    {
        $page = $this->submit([$this->line(['per_box' => '4']), $this->sized('100', '150')]);   // 12 rolls, 4 per box = 3 boxes; no packing = 1
        $token = $page->get('offerToken');
        $seller = QuickOffer::find($token);
        [$first, $second] = $seller->listings()->oldest('id')->get()->all();
        $this->assertSame(3, \App\Support\BoxLabels::boxCount($first));

        $page->assertSee(__('Print box labels'))->assertSee(route('offer.box-labels', $token), false)
            ->assertSee('name="boxes['.$first->id.']"', false)->assertSee('value="3"', false);
        $this->get(route('offer.show', $token))->assertOk()->assertSee(__('Print box labels'));

        $pages = fn (string $pdf) => preg_match_all('#/Type\s*/Page[^s]#', $pdf);
        $pdf = $this->get(route('offer.box-labels', $token))->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertSame(4, $pages($pdf));                                                // 3 + 1, one label per box
        $pdf = $this->get(route('offer.box-labels', ['token' => $token, 'boxes' => [$first->id => 2, $second->id => 0]]))->getContent();
        $this->assertSame(2, $pages($pdf));                                                // 0 skips an item
        $this->get(route('offer.box-labels', ['token' => $token, 'mode' => 'download']))->assertHeader('Content-Disposition', 'attachment; filename="box-labels.pdf"');
        $this->get(route('offer.box-labels', ['token' => $token, 'mode' => 'print']))->assertOk()->assertSee('print()', false);

        // The link is the key: a wrong one shows nothing.
        $this->get(route('offer.box-labels', (string) \Illuminate\Support\Str::uuid()))->assertNotFound();
        $this->get(route('offer.box-labels', 'not-a-token'))->assertNotFound();
    }

    public function test_lines_and_contacts_are_validated(): void
    {
        $size = $this->labels->attributes->firstWhere('code', 'size')->id;
        $this->submit([$this->sized('', '', ['quantity' => '0'])])
            ->assertHasErrors(["lines.0.values.$size.w", 'lines.0.quantity']);
        $this->assertDatabaseCount('sellers', 1);
    }

    public function test_existing_email_or_inn_is_refused(): void
    {
        $this->seller->forceFill(['email' => 'aziz@example.uz'])->save();
        $this->submit([$this->line()])->assertHasErrors(['email']);
    }

    public function test_offer_page_shows_status_and_adds_lines(): void
    {
        Notification::fake();
        [$seller, $token] = app(QuickOffer::class)->create(
            ['company' => 'Oqtepa', 'inn' => '305000111', 'name' => 'Aziz', 'phone' => '+998901112233', 'email' => 'a@b.uz', 'locale' => 'uz'],
            [$this->line()],
        );

        $this->get(route('offer.show', $token))->assertOk()->assertSee('Oqtepa')->assertSee('noindex', false);
        $this->get('/offer/'.\Illuminate\Support\Str::uuid())->assertNotFound();
        $this->get('/offer/not-a-uuid')->assertNotFound();

        Livewire::test(OfferStatus::class, ['token' => $token])
            ->set('lines', [$this->sized('30', '20')])
            ->call('save')->assertHasNoErrors();
        $this->assertCount(2, $seller->listings()->get());

        // A renewed link replaces the old one.
        $new = app(QuickOffer::class)->renewToken($seller);
        $this->get(route('offer.show', $token))->assertNotFound();
        $this->get(route('offer.show', $new))->assertOk();
    }

    public function test_shared_phone_links_the_bot_and_shows_the_offer(): void
    {
        Notification::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        [$seller] = app(QuickOffer::class)->create(
            ['company' => 'Oqtepa', 'inn' => '305000111', 'name' => 'Aziz', 'phone' => '+998901112233', 'email' => 'a@b.uz', 'locale' => 'uz'],
            [$this->line()],
        );

        // Someone else's contact is not accepted.
        $this->webhook(['message' => ['chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555],
            'contact' => ['phone_number' => '998901112233', 'user_id' => 999]]])->assertOk();
        $this->assertNull($seller->users()->first()->telegram_chat_id);

        $this->webhook(['message' => ['chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555],
            'contact' => ['phone_number' => '998901112233', 'user_id' => 555]]])->assertOk();
        $this->assertSame('555', $seller->users()->first()->telegram_chat_id);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains((string) $r['text'], 'Oqtepa'));

        $this->webhook(['message' => ['chat' => ['id' => 555, 'type' => 'private'], 'from' => ['id' => 555], 'text' => '/offers']])->assertOk();
    }

    public function test_seller_hears_about_review_in_telegram(): void
    {
        Notification::fake();
        $this->seller->forceFill(['telegram_chat_id' => '42'])->save();
        $service = app(ListingService::class);
        $listing = $service->save($this->seller->seller, ['category_id' => $this->labels->id, 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true], $this->labelValues());
        $service->approve($listing);
        Notification::assertSentTo($this->seller, \App\Notifications\ListingReviewed::class);
    }

    private function webhook(array $update)
    {
        return $this->postJson('/telegram/webhook', ['update_id' => 1] + $update, ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret']);
    }

    public function test_free_categories_each_ask_their_own_fields_and_packing(): void
    {
        Notification::fake();
        $thermal = \App\Models\Category::where('slug', 'thermal-paper')->with('attributes.options')->first();
        $rfid = \App\Models\Category::where('slug', 'rfid-labels')->with('attributes.options')->first();
        $t = fn (string $code) => $thermal->attributes->firstWhere('code', $code);
        $r = fn (string $code) => $rfid->attributes->firstWhere('code', $code);

        $form = Livewire::test(QuickSell::class);
        $cats = $form->viewData('lineCategories')->pluck('slug')->all();
        $this->assertContains('labels', $cats);
        $this->assertContains('rfid-labels', $cats);
        $this->assertContains('thermal-paper', $cats);
        $this->assertNotContains('printers', $cats);

        // Picking thermal paper empties the form and switches the units.
        $form->set('draft.category', (string) $thermal->id)->assertSet('draft.unit', 'rolls');

        $receipt = [
            'category' => (string) $thermal->id,
            'values' => [$t('paper_purpose')->id => (string) $t('paper_purpose')->options[0]->id, $t('paper_width')->id => '57', $t('paper_density')->id => '48', $t('paper_color')->id => (string) $t('paper_color')->options[0]->id],
            'quantity' => '40', 'unit' => 'boxes', 'per_roll' => '', 'per_box' => '50', 'price' => '2000000', 'note' => '',
        ];
        $tag = $this->line(['category' => (string) $rfid->id, 'per_roll' => '2000', 'per_box' => '6', 'price' => '10800']);
        $tag['values'][$r('rfid_frequency')->id] = (string) $r('rfid_frequency')->options[0]->id;

        $this->submit([$receipt, $tag])->assertHasNoErrors();
        $seller = Seller::where('inn', '305123456')->firstOrFail();
        $paper = $seller->listings()->where('category_id', $thermal->id)->firstOrFail();
        // A quick offer sells the whole batch.
        $this->assertSame(['batch'], $seller->listings()->pluck('sell_by')->unique()->values()->all());
        $this->assertEquals(50000, $paper->price);            // 2 000 000 for all 40 boxes
        $this->assertSame(50, $paper->rolls_per_box);
        $this->assertNull($paper->pcs_per_roll);               // receipt rolls have no pieces
        $label = $seller->listings()->where('category_id', $rfid->id)->with('values.attribute')->firstOrFail();
        $this->assertSame(6, $label->rolls_per_box);
        $this->assertEquals(2000, $label->values->firstWhere('attribute.code', 'labels_per_roll')->value_number);
        $this->assertEquals(900, $label->price);               // 10 800 for 12 rolls
    }

    public function test_rfid_needs_its_frequency(): void
    {
        $rfid = \App\Models\Category::where('slug', 'rfid-labels')->with('attributes')->first();
        $freq = $rfid->attributes->firstWhere('code', 'rfid_frequency')->id;
        $this->submit([$this->line(['category' => (string) $rfid->id])])->assertHasErrors(["lines.0.values.$freq"]);
    }

    public function test_qr_start_asks_language_then_phone_and_keeps_the_language(): void
    {
        Notification::fake();
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        [$seller] = app(QuickOffer::class)->create(
            ['company' => 'Oqtepa', 'inn' => '305000111', 'name' => 'Aziz', 'phone' => '+998901112233', 'email' => 'a@b.uz', 'locale' => 'uz'],
            [$this->line()],
        );
        $chat = ['chat' => ['id' => 777, 'type' => 'private'], 'from' => ['id' => 777]];

        $this->webhook(['message' => $chat + ['text' => '/start seller']])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains(json_encode($r['reply_markup'] ?? ''), 'lang:ru'));

        $this->webhook(['callback_query' => ['id' => 'cb1', 'data' => 'lang:ru', 'message' => ['message_id' => 5, 'chat' => ['id' => 777]]]])->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), 'sendMessage') && str_contains(json_encode($r['reply_markup'] ?? ''), 'request_contact'));

        $this->webhook(['message' => $chat + ['contact' => ['phone_number' => '+998 90 111 22 33', 'user_id' => 777]]])->assertOk();
        $user = $seller->users()->first();
        $this->assertSame('777', $user->telegram_chat_id);
        $this->assertSame('ru', $user->locale);
    }

    public function test_fill_add_repeat_then_steps(): void
    {
        $line = $this->line();
        $form = Livewire::test(QuickSell::class)
            ->call('toCompany')->assertHasErrors('lines')->assertSet('step', 1); // nothing added yet

        // Fill the form, press Add: it joins the list and the form empties (category and unit stay).
        $form->set('draft', $line)->call('addLine')->assertHasNoErrors()
            ->assertCount('lines', 1)->assertSet('draft.quantity', '')
            ->assertSet('draft.category', $line['category'])->assertSet('draft.unit', 'rolls');

        // The batch price is required.
        $form->set('draft', ['price' => ''] + $line)->call('addLine')->assertHasErrors('draft.price')->assertCount('lines', 1);
        $form->set('draft', ['values' => []] + $this->line(['quantity' => '']));

        // An incomplete form is refused and stays in the form.
        $form->set('draft.quantity', '5')->call('addLine')->assertHasErrors()->assertCount('lines', 1);

        // Edit brings an item back into the form; Next takes a filled-in form along.
        $form->call('editLine', 0)->assertCount('lines', 0)->assertSet('draft.quantity', '12')
            ->call('toCompany')->assertHasNoErrors()->assertCount('lines', 1)->assertSet('step', 2)
            ->call('back')->assertSet('step', 1);
    }

    public function test_label_colour_asks_the_code_only_when_colored(): void
    {
        $labels = \App\Models\Category::where('slug', 'labels')->first();
        $fields = QuickOffer::quickFields($labels);
        $color = $fields->firstWhere('code', 'label_color');
        $code = $fields->firstWhere('code', 'label_color_code');
        $this->assertNotNull($color);
        $this->assertNotNull($code);
        $colored = \App\Support\DependentFields::requiredOption($color, 'label_color_code');
        $white = $color->options->firstWhere('id', '!=', $colored)->id;

        $line = $this->line();
        $form = Livewire::test(QuickSell::class);
        $form->set('draft', $line)->set("draft.values.{$color->id}", (string) $white)->call('addLine')->assertHasNoErrors();
        $form->set('draft', $line)->set("draft.values.{$color->id}", (string) $colored)->call('addLine')->assertHasErrors("draft.values.{$code->id}")
            ->set("draft.values.{$code->id}", '#E53935')->call('addLine')->assertHasNoErrors()->assertCount('lines', 2);
    }
}
