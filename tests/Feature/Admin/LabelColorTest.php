<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Seller\ListingForm;
use App\Services\ListingService;
use App\Support\LabelDrawing;
use Livewire\Livewire;

class LabelColorTest extends AdminTestCase
{
    private function attr(string $code)
    {
        return $this->labels->attributes->firstWhere('code', $code);
    }

    private function option(string $code, string $en)
    {
        return $this->attr($code)->options->first(fn ($o) => $o->t('value', 'en') === $en);
    }

    private function form(array $extra)
    {
        return Livewire::actingAs($this->seller)->test(ListingForm::class)
            ->set('category_id', $this->labels->id)
            ->set('values', $extra + $this->labelValues())
            ->set('quantity', 10)->set('price', 1000);
    }

    public function test_color_code_is_asked_only_for_colored_labels(): void
    {
        $code = $this->attr('label_color_code');

        $white = $this->form([$this->attr('label_color')->id => $this->option('label_color', 'White')->id]);
        $this->assertFalse($white->instance()->showsField($code));
        $white->call('save')->assertHasNoErrors();

        $colored = $this->form([$this->attr('label_color')->id => $this->option('label_color', 'Colored')->id]);
        $this->assertTrue($colored->instance()->showsField($code));
        $colored->call('save')->assertHasErrors("values.{$code->id}");
        $colored->set("values.{$code->id}", 'Pantone 186 C #C8102E')->call('save')->assertHasNoErrors();
        $colored->set("values.{$code->id}", '<script>')->call('save')->assertHasErrors("values.{$code->id}");
    }

    public function test_code_is_dropped_when_not_colored_and_drawn_when_it_is(): void
    {
        $service = app(ListingService::class);
        $code = $this->attr('label_color_code');
        $base = ['category_id' => $this->labels->id, 'name_suffix' => 'Color', 'quantity' => 5, 'unit' => 'rolls', 'price_on_request' => true];

        $white = $service->save($this->seller->seller, $base, [
            $this->attr('label_color')->id => $this->option('label_color', 'White')->id, $code->id => '#FF0000',
        ] + $this->labelValues());
        $this->assertFalse($white->values()->where('attribute_id', $code->id)->exists());

        $red = $service->save($this->seller->seller, ['name_suffix' => 'Red'] + $base, [
            $this->attr('label_color')->id => $this->option('label_color', 'Colored')->id, $code->id => 'Pantone 186 C #c8102e',
        ] + $this->labelValues());
        $layout = LabelDrawing::build($this->labels->fieldAttributes(), $red->load('values.attribute')->formValues(), null);
        $this->assertSame('#C8102E', $layout['face']['fill']);

        $service->approve($red);
        $this->get(route('listings.show', $red->slug))->assertOk()
            ->assertSee('Pantone 186 C #c8102e')->assertSee('background:#C8102E', false)->assertSee('fill:#C8102E', false);
    }
}
