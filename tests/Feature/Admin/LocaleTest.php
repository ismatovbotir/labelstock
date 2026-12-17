<?php

namespace Tests\Feature\Admin;

class LocaleTest extends AdminTestCase
{
    public function test_switching_language_translates_menu_and_catalog(): void
    {
        $this->actingAs($this->super);

        $this->post('/locale/ru')->assertRedirect();
        $this->get('/admin')->assertSee(['Категории', 'Этикетки', 'Риббоны', 'ТСД']);

        $this->post('/locale/zh');
        $this->get('/admin')->assertSee(['分类', '标签', '碳带']);

        $this->post('/locale/uz');
        $this->get('/admin')->assertSee(['Kategoriyalar', 'Etiketkalar']);
    }

    public function test_unknown_language_is_rejected(): void
    {
        $this->post('/locale/de')->assertNotFound();
    }
}
