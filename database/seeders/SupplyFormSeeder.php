<?php

namespace Database\Seeders;

use App\Enums\AttributeType;
use App\Models\Category;
use App\Support\FieldDefaults;
use App\Support\SupplyForm;
use Illuminate\Support\Facades\DB;

/**
 * Labels: "Type" (Roll / Fan-fold) right before the core. Required, Roll by default; label batches listed before the
 * field existed are rolls. Runs in CatalogSeeder; safe to run again on older databases:
 *   php artisan db:seed --class=SupplyFormSeeder
 */
class SupplyFormSeeder extends CatalogSeeder
{
    public function run(): void
    {
        $labels = Category::whereNull('parent_id')->where('slug', 'labels')->first();
        if (! $labels || $labels->attributes()->where('code', SupplyForm::CODE)->exists()) {
            return;
        }
        $core = $labels->attributes()->where('code', 'core')->first();
        $sort = (int) ($core?->sort ?? $labels->attributes()->max('sort') + 1);
        $labels->attributes()->where('sort', '>=', $sort)->increment('sort');
        // In the name right before the core: a fan-fold label has no core ("Roll" itself is left out of names).
        $order = (int) ($core?->name_order ?? $labels->attributes()->max('name_order') + 1);
        $labels->attributes()->where('name_order', '>=', $order)->increment('name_order');
        $this->createAttribute($labels, [['Turi', 'Type', 'Тип', '类型'], SupplyForm::CODE, AttributeType::Select, null, true, $order, [
            ['Rulon', SupplyForm::ROLL, 'Рулон', '卷装'],
            ['Fan-fold (taxlama)', SupplyForm::FANFOLD, 'Фальцованные (fan-fold)', '折叠式 (fan-fold)'],
        ]], $sort);

        $type = $labels->attributes()->with('options')->where('code', SupplyForm::CODE)->first();
        FieldDefaults::setByName($type, SupplyForm::ROLL);

        $categoryIds = [$labels->id, ...$labels->children()->pluck('id')];
        DB::table('listings')->whereIn('category_id', $categoryIds)->orderBy('id')->pluck('id')->chunk(500)
            ->each(fn ($ids) => DB::table('listing_attribute_values')->insert($ids->map(fn ($id) => [
                'listing_id' => $id, 'attribute_id' => $type->id, 'attribute_option_id' => $type->default_value,
            ])->values()->all()));
    }
}
