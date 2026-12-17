<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Super\LabelShapes;
use App\Models\LabelShape;
use App\Support\ShapeOutline;
use Livewire\Livewire;

/** Visual outline editor for custom die-cuts: the server builds the SVG path from the outline. */
class ShapeEditorTest extends AdminTestCase
{
    public function test_outline_becomes_a_path_with_rounded_corners_and_holes(): void
    {
        $path = ShapeOutline::toPath(ShapeOutline::make([[0, 0, 2], [22, 0, 2], [22, 5], [0, 5]], [[8, 2, 2]]));

        $this->assertSame('M2 0 L20 0 A2 2 0 0 1 22 2 L22 5 L0 5 L0 2 A2 2 0 0 1 2 0 Z M7 2 A1 1 0 1 0 9 2 A1 1 0 1 0 7 2 Z', $path);
    }

    public function test_radius_shrinks_to_fit_short_edges(): void
    {
        // 4×4 square with R10 corners: the radius can only be 2.
        $this->assertStringContainsString('A2 2 0 0 1', ShapeOutline::toPath(ShapeOutline::make([[0, 0, 10], [4, 0, 10], [4, 4, 10], [0, 4, 10]])));
    }

    public function test_seeded_jewelry_shapes_open_in_the_editor(): void
    {
        $tail = LabelShape::where('slug', 'jewelry-rat-tail-horizontal')->firstOrFail();

        $this->assertCount(17, $tail->outline['points']);
        $this->assertSame(ShapeOutline::toPath($tail->outline), $tail->svg_path);
        $this->assertCount(1, LabelShape::where('slug', 'jewelry-hang-tag-with-hole')->value('outline')['holes'] ?? []);
    }

    public function test_saving_builds_the_path_from_the_outline_not_from_the_client(): void
    {
        Livewire::actingAs($this->super)->test(LabelShapes::class)
            ->set('type', 'custom')->set('names.uz', 'Uchburchak')
            ->set('path_width', 20)->set('path_height', 10)
            ->set('outline', ['points' => [['x' => 0, 'y' => 10, 'r' => 0], ['x' => 10, 'y' => 0, 'r' => 0], ['x' => 20, 'y' => 10, 'r' => 0]], 'holes' => []])
            ->set('svg_path', 'M0 0 H999 Z')
            ->call('save')->assertHasNoErrors();

        $shape = LabelShape::where('slug', 'uchburchak')->sole();
        $this->assertSame('M0 10 L10 0 L20 10 L0 10 Z', $shape->svg_path);
        $this->assertCount(3, $shape->outline['points']);
    }

    public function test_outline_needs_three_valid_points(): void
    {
        Livewire::actingAs($this->super)->test(LabelShapes::class)
            ->set('type', 'custom')->set('names.uz', 'Chiziq')
            ->set('outline', ['points' => [['x' => 0, 'y' => 0, 'r' => 0], ['x' => 'abc', 'y' => 0, 'r' => 0], ['x' => 5, 'y' => 5, 'r' => -1]], 'holes' => []])
            ->call('save')->assertHasErrors(['outline.points.1.x', 'outline.points.2.r']);
    }

    public function test_a_typed_path_still_works_without_the_editor(): void
    {
        Livewire::actingAs($this->super)->test(LabelShapes::class)
            ->set('type', 'custom')->set('names.uz', 'Sakkizburchak')
            ->set('outline', null)->set('svg_path', 'M8 0 H52 L60 8 V32 L52 40 H8 L0 32 V8 Z')
            ->call('save')->assertHasNoErrors();

        $shape = LabelShape::where('slug', 'sakkizburchak')->sole();
        $this->assertNull($shape->outline);
        $this->assertSame('M8 0 H52 L60 8 V32 L52 40 H8 L0 32 V8 Z', $shape->svg_path);
    }

    public function test_shape_page_loads_the_editor(): void
    {
        $this->actingAs($this->super)->get('/admin/shapes')->assertOk()->assertSee('js/shape-editor.js', false);
    }
}
