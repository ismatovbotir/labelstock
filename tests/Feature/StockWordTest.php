<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\StockWord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockWordTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_is_wrapped_in_text_only(): void
    {
        $html = '<p title="stock">Mening Stockim · Fresh stock · LabelStock</p><input placeholder="Find stock">'
            .'<script>let stock = 1</script><select><option>Stock</option></select><title>Stock</title>';
        $out = StockWord::highlight($html);

        $this->assertStringContainsString('Mening <span class="stk">Stock</span>im', $out);
        $this->assertStringContainsString('Fresh <span class="stk">stock</span>', $out);
        $this->assertStringContainsString('LabelStock</p>', $out);
        $this->assertStringContainsString('title="stock"', $out);
        $this->assertStringContainsString('placeholder="Find stock"', $out);
        $this->assertStringContainsString('let stock = 1', $out);
        $this->assertStringContainsString('<option>Stock</option>', $out);
        $this->assertStringContainsString('<title>Stock</title>', $out);
        // Running it again changes nothing (page middleware over Livewire components).
        $this->assertSame($out, StockWord::highlight($out));
    }

    public function test_pages_show_stock_in_every_language(): void
    {
        $this->get('/')->assertOk()->assertSee('<span class="stk">Stock</span>', false);
        $this->get('/ru')->assertOk()->assertSee('<span class="stk">Stock</span>', false);
    }
}
