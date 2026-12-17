<?php

namespace Tests\Feature\Admin;

use App\Contracts\CatalogTranslator;
use App\Exceptions\TranslationFailed;
use App\Livewire\Admin\Super\Categories;
use App\Livewire\Admin\Super\CategoryAttributes;
use App\Services\ClaudeCatalogTranslator;
use Livewire\Livewire;

class TranslationTest extends AdminTestCase
{
    /** Bind a fake translator that records what it was asked. */
    private function fakeTranslator(?array $answer = null, bool $fail = false): object
    {
        $fake = new class($answer, $fail) implements CatalogTranslator
        {
            public array $asked = [];

            public function __construct(private ?array $answer, private bool $fail) {}

            public function translate(array $items): array
            {
                $this->asked = $items;
                if ($this->fail) {
                    throw new TranslationFailed('Claude is busy right now. Try again in a minute.');
                }

                return $this->answer ?? collect($items)->map(fn ($i) => [
                    'en' => "EN {$i['text']}", 'ru' => "RU {$i['text']}", 'zh' => "ZH {$i['text']}",
                ])->all();
            }
        };
        $this->app->instance(CatalogTranslator::class, $fake);

        return $fake;
    }

    public function test_fills_only_empty_translation_fields(): void
    {
        $fake = $this->fakeTranslator();

        Livewire::actingAs($this->super)->test(Categories::class)
            ->set('names.uz', 'Termo rulonlar')
            ->set('names.ru', 'Термо (своё)')
            ->call('translate')
            ->assertSet('names.en', 'EN Termo rulonlar')
            ->assertSet('names.ru', 'Термо (своё)')   // admin's own text is kept
            ->assertSet('names.zh', 'ZH Termo rulonlar')
            ->assertHasNoErrors();

        // Empty prefix was not sent to Claude.
        $this->assertSame(['name'], array_keys($fake->asked));
    }

    public function test_translates_attribute_name_and_option_rows(): void
    {
        $this->fakeTranslator();

        Livewire::actingAs($this->super)->test(CategoryAttributes::class, ['category' => $this->labels])
            ->set('names.uz', 'Rang')
            ->set('optionRows', [['id' => null, 'uz' => 'Oq', 'en' => '', 'ru' => '', 'zh' => '']])
            ->call('translate')
            ->assertSet('names.en', 'EN Rang')
            ->assertSet('optionRows.0.ru', 'RU Oq');
    }

    public function test_api_errors_are_shown_and_fields_left_untouched(): void
    {
        $this->fakeTranslator(fail: true);

        Livewire::actingAs($this->super)->test(Categories::class)
            ->set('names.uz', 'Termo rulonlar')
            ->call('translate')
            ->assertHasErrors('translate')
            ->assertSet('names.en', '');
    }

    public function test_parse_keeps_requested_keys_and_locales_only(): void
    {
        $json = json_encode(['translations' => [
            ['key' => 'name', 'en' => 'Thermal rolls', 'ru' => 'Терморулоны', 'zh' => '热敏卷'],
            ['key' => 'injected', 'en' => 'x', 'ru' => 'x', 'zh' => 'x'],
            ['key' => 'opt0', 'en' => ' White ', 'ru' => '', 'zh' => '白色'],
        ]]);

        $this->assertSame([
            'name' => ['en' => 'Thermal rolls', 'ru' => 'Терморулоны', 'zh' => '热敏卷'],
            'opt0' => ['en' => 'White', 'zh' => '白色'],
        ], ClaudeCatalogTranslator::parse($json, ['name', 'opt0'], ['en', 'ru', 'zh']));
    }

    public function test_parse_rejects_malformed_output(): void
    {
        $this->expectException(TranslationFailed::class);
        ClaudeCatalogTranslator::parse('not json', ['name'], ['en']);
    }
}
