<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;

class AccessTest extends AdminTestCase
{
    public function test_guests_are_refused_when_demo_switcher_is_off(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_super_admin_can_open_every_super_page(): void
    {
        $this->actingAs($this->super);

        foreach (['/admin', '/admin/categories', '/admin/categories/labels', '/admin/categories/labels/attributes', '/admin/telegram', '/admin/shapes', '/admin/moderation', '/admin/sellers'] as $url) {
            $this->get($url)->assertOk();
        }

        // Every category is a sidebar menu item.
        $this->withSession(['locale' => 'en'])->get('/admin')->assertSee(['Labels', 'Ribbons', 'Printers', 'PDAs', 'Scanners', 'Accessories']);
    }

    public function test_seller_cannot_open_super_admin_pages(): void
    {
        $this->actingAs($this->seller);

        foreach (['/admin/categories', '/admin/categories/labels/attributes', '/admin/telegram', '/admin/shapes', '/admin/moderation', '/admin/sellers'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->get('/admin/listings')->assertOk();
        $this->get('/admin/listings/create')->assertOk();
    }

    public function test_super_admin_cannot_open_seller_pages(): void
    {
        $this->actingAs($this->super)->get('/admin/listings/create')->assertForbidden();
    }

    public function test_demo_role_switcher_switches_users(): void
    {
        config(['labelstock.demo_role_switcher' => true]);

        $this->get('/admin')->assertOk();
        $this->assertAuthenticatedAs($this->super);

        $this->post('/admin/switch-role/seller')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->seller);
        $this->assertSame(Role::Seller, auth()->user()->role);
    }

    public function test_demo_role_switcher_is_unavailable_when_disabled(): void
    {
        $this->actingAs($this->super)->post('/admin/switch-role/seller')->assertNotFound();
    }
}
