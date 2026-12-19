<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\QuoteRequest;
use App\Models\Seller;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** Demo accounts for the role switcher, plus sample listings in every status. */
class DemoSeeder extends Seeder
{
    public function run(ListingService $service): void
    {
        // The demo admin, unless SuperAdminSeeder already made one with this email from .env.
        if (! User::where('email', 'admin@labelstock.test')->exists()) {
            $super = new User(['name' => 'Super Admin', 'email' => 'admin@labelstock.test', 'password' => Hash::make('password')]);
            $super->forceFill(['role' => Role::SuperAdmin, 'email_verified_at' => now()])->save();
        }

        $seller = Seller::create(['name' => 'Etiket Print LLC', 'slug' => 'etiket-print', 'email' => 'sales@etiket.test', 'phone' => '+998 90 000 00 00', 'status' => 'verified', 'inn' => '301234567', 'vat_payer' => true]);
        $seller->forceFill(['verified_at' => now()->subWeeks(2), 'address' => 'Chilonzor 9, Tashkent', 'about' => 'Label printing house: thermal and self-adhesive labels, surplus stock from our own production.', 'mobile_phone' => '+998901234567', 'profile_completed_at' => now()] + \App\Support\Places::fromRegistry('Toshkent'))->save();
        $other = Seller::create(['name' => 'Samarkand Label Co', 'slug' => 'samarkand-label', 'email' => 'info@samlabel.test', 'phone' => '+998 91 000 00 00', 'status' => 'pending']);
        $other->forceFill(['address' => 'Registon 5, Samarkand', 'about' => 'Reseller of labels and ribbons in Samarkand region.', 'profile_completed_at' => now()]
            + ['city_id' => \App\Models\City::where('name', 'Samarqand')->value('id')] + \App\Support\Places::fromRegistry('Samarqand viloyati'))->save();

        // Demo: one seller in its free period (as if its first paid-category batch was approved), one whose period has
        // lapsed (paid-category listings hidden from buyers).
        $seller->startTrial();
        $other->forceFill(['trial_ends_at' => now()->subDays(33), 'paid_until' => now()->subDays(3)])->save();

        foreach ([[$seller, 'Seller Demo', 'seller@labelstock.test'], [$other, 'Other Seller', 'other@labelstock.test']] as [$company, $name, $email]) {
            $u = new User(['name' => $name, 'email' => $email, 'password' => Hash::make('password')]);
            $u->forceFill(['role' => Role::Seller, 'seller_id' => $company->id, 'email_verified_at' => now()])->save();
        }

        $labels = Category::where('slug', 'labels')->with('attributes.options')->first();
        $opt = fn (Category $c, string $code, int $i) => $c->attributes->firstWhere('code', $code)->options[$i]->id;
        $attr = fn (Category $c, string $code): int => $c->attributes->firstWhere('code', $code)->id;
        $shape = fn (string $slug): int => LabelShape::where('slug', $slug)->value('id');

        $samples = [
            [$seller, 'approved', 'Batch A', 420, 'rolls', 10, 38000, [
                $attr($labels, 'size') => ['w' => 58, 'h' => 40], $attr($labels, 'shape') => $shape('rectangle'), $attr($labels, 'labels_across') => 1, $attr($labels, 'gap') => 3, $attr($labels, 'material') => $opt($labels, 'material', 0),
                $attr($labels, 'core') => $opt($labels, 'core', 2), $attr($labels, 'labels_per_roll') => 1000,
                $attr($labels, 'liner_color') => $opt($labels, 'liner_color', 1), $attr($labels, 'winding') => $opt($labels, 'winding', 0)]],
            [$seller, 'pending', 'Tashkent stock', 120, 'rolls', 5, null, [
                $attr($labels, 'size') => ['w' => 100, 'h' => 150], $attr($labels, 'shape') => $shape('rectangle'), $attr($labels, 'labels_across') => 1, $attr($labels, 'gap') => 3, $attr($labels, 'material') => $opt($labels, 'material', 1),
                $attr($labels, 'core') => $opt($labels, 'core', 2), $attr($labels, 'labels_per_roll') => 500, $attr($labels, 'liner_color') => $opt($labels, 'liner_color', 0)]],
            [$seller, 'draft', 'Freezer', 60, 'boxes', 1, 210000, [
                $attr($labels, 'size') => ['w' => 40, 'h' => 40], $attr($labels, 'shape') => $shape('round'), $attr($labels, 'labels_across') => 2, $attr($labels, 'gap') => 2, $attr($labels, 'material') => $opt($labels, 'material', 3),
                $attr($labels, 'core') => $opt($labels, 'core', 0), $attr($labels, 'adhesive') => $opt($labels, 'adhesive', 2)]],
            [$seller, 'approved', 'Zargarlik', 200, 'rolls', 10, 45000, [
                $attr($labels, 'size') => ['w' => 58, 'h' => 13], $attr($labels, 'shape') => $shape('jewelry-barbell'), $attr($labels, 'labels_across') => 1, $attr($labels, 'gap') => 3,
                $attr($labels, 'material') => $opt($labels, 'material', 3), $attr($labels, 'core') => $opt($labels, 'core', 0),
                $attr($labels, 'labels_per_roll') => 1000, $attr($labels, 'liner_color') => $opt($labels, 'liner_color', 3), $attr($labels, 'winding') => $opt($labels, 'winding', 0)]],
            [$other, 'pending', 'Overrun', 900, 'rolls', 50, 9500, [
                $attr($labels, 'size') => ['w' => 43, 'h' => 25], $attr($labels, 'shape') => $shape('rectangle'), $attr($labels, 'labels_across') => 3, $attr($labels, 'gap') => 0, $attr($labels, 'material') => $opt($labels, 'material', 2),
                $attr($labels, 'core') => $opt($labels, 'core', 0)]],
        ];

        foreach ($samples as [$owner, $status, $suffix, $qty, $unit, $moq, $price, $values]) {
            $listing = $service->save($owner, [
                'category_id' => $labels->id, 'name_suffix' => $suffix, 'quantity' => $qty, 'unit' => $unit,
                'price' => $price, 'price_on_request' => $price === null, 'currency' => 'UZS',
            ], $values);

            $listing->forceFill([
                'status' => $status,
                'submitted_at' => $status === 'draft' ? null : now()->subHours(rand(2, 40)),
                'approved_at' => $status === 'approved' ? now()->subHour() : null,
            ])->save();
        }

        $this->thermalPaper($service, $seller, $other);

        $pdas = Category::where('slug', 'pdas')->with('attributes.options')->first();
        $pda = $service->save($seller, [
            'category_id' => $pdas->id, 'name_suffix' => 'Box of 10', 'quantity' => 10, 'unit' => 'pcs',
            'price' => 3900000, 'price_on_request' => false, 'currency' => 'UZS',
        ], [$attr($pdas, 'brand') => $opt($pdas, 'brand', 0), $attr($pdas, 'model') => 'TC21', $attr($pdas, 'condition') => $opt($pdas, 'condition', 1)]);
        $pda->forceFill(['status' => 'pending', 'submitted_at' => now()->subHours(5)])->save();

        // Two quote requests on the demo seller's first live listing.
        $live = $seller->listings()->where('status', 'approved')->first();
        if ($live) {
            foreach ([
                ['Aziz Karimov', 'Oziq-ovqat Savdo', '+998 93 111 22 33', null, 10, 'Toshkentga yetkazib berish kerak. Fakturasi bilan.', 'uz', 'new'],
                ['Elena Petrova', 'Logistic Pro', '+998 97 444 55 66', 'elena@logpro.test', 5, 'Can you deliver to Chirchiq this week?', 'en', 'in_progress'],
            ] as [$name, $company, $phone, $email, $qty, $msg, $locale, $status]) {
                (new QuoteRequest([
                    'buyer_name' => $name, 'buyer_company' => $company, 'buyer_phone' => $phone,
                    'buyer_email' => $email, 'quantity' => $qty, 'message' => $msg,
                ]))->forceFill([
                    'listing_id' => $live->id, 'seller_id' => $seller->id, 'locale' => $locale, 'status' => $status,
                    'answered_at' => $status !== 'new' ? now()->subHour() : null,
                ])->save();
            }
        }
    }

    /** Sample thermal paper and tag rolls (receipts, tickets with a black mark, price tags and hang tags with notches). */
    public function thermalPaper(ListingService $service, Seller $seller, Seller $other): void
    {
        $paper = Category::where('slug', 'thermal-paper')->with('attributes.options')->first();
        if (! $paper) {
            return;
        }
        $id = fn (string $code): int => $paper->attributes->firstWhere('code', $code)->id;
        $opt = fn (string $code, string $en): int => $paper->attributes->firstWhere('code', $code)->options->first(fn ($o) => $o->t('value', 'en') === $en)->id;

        $samples = [
            [$seller, 'approved', 'ECO', 2400, 'rolls', 100, 2500, [
                $id('paper_purpose') => $opt('paper_purpose', 'Receipt'), $id('paper_width') => 57, $id('paper_length') => 30,
                $id('paper_density') => 48, $id('paper_color') => $opt('paper_color', 'White'), $id('paper_coating') => $opt('paper_coating', 'Standard (ECO)'),
                $id('paper_diameter') => 40, $id('paper_core') => $opt('paper_core', '12 mm'), $id('paper_origin') => $opt('paper_origin', 'China'),
            ]],
            [$seller, 'approved', 'TOP', 600, 'rolls', 50, 7800, [
                $id('paper_purpose') => $opt('paper_purpose', 'Receipt'), $id('paper_width') => 80, $id('paper_length') => 80,
                $id('paper_density') => 55, $id('paper_color') => $opt('paper_color', 'White'), $id('paper_coating') => $opt('paper_coating', 'Top-coated (TOP)'),
                $id('paper_diameter') => 80, $id('paper_core') => $opt('paper_core', '18 mm'), $id('paper_origin') => $opt('paper_origin', 'Japan'),
            ]],
            [$seller, 'approved', 'Pink', 300, 'rolls', 20, 3200, [
                $id('paper_purpose') => $opt('paper_purpose', 'Receipt'), $id('paper_width') => 57, $id('paper_length') => 25,
                $id('paper_density') => 48, $id('paper_color') => $opt('paper_color', 'Pink'), $id('paper_core') => $opt('paper_core', '12 mm'),
            ]],
            [$seller, 'approved', 'Queue', 80, 'rolls', 5, null, [
                $id('paper_purpose') => $opt('paper_purpose', 'Ticket / queue'), $id('paper_width') => 80, $id('paper_length') => 50,
                $id('paper_density') => 80, $id('paper_color') => $opt('paper_color', 'White'), $id('paper_coating') => $opt('paper_coating', 'Top-coated (TOP)'),
                $id('black_mark') => $opt('black_mark', 'On the back'), $id('mark_pitch') => 120, $id('mark_height') => 5,
                $id('perforation') => $opt('perforation', 'Yes'), $id('paper_core') => $opt('paper_core', '1″ (25 mm)'),
            ]],
            [$seller, 'approved', 'Sale tags', 150, 'rolls', 10, 18000, [
                $id('paper_purpose') => $opt('paper_purpose', 'Price tag'), $id('paper_width') => 40, $id('paper_length') => 60,
                $id('paper_density') => 120, $id('paper_color') => $opt('paper_color', 'Yellow'),
                $id('notch') => $opt('notch', 'Both sides'), $id('notch_pitch') => 30, $id('notch_height') => 3, $id('notch_width') => 3,
                $id('perforation') => $opt('perforation', 'Yes'), $id('paper_core') => $opt('paper_core', '1″ (25 mm)'),
            ]],
            [$seller, 'approved', 'Apparel', 40, 'boxes', 1, 950000, [
                $id('paper_purpose') => $opt('paper_purpose', 'Hang tag'), $id('paper_width') => 35, $id('paper_length') => 100,
                $id('paper_density') => 200, $id('paper_color') => $opt('paper_color', 'White'),
                $id('notch') => $opt('notch', 'Both sides'), $id('notch_pitch') => 50, $id('notch_height') => 4, $id('notch_width') => 4,
                $id('hole') => $opt('hole', 'Round hole'), $id('hole_diameter') => 4,
                $id('paper_core') => $opt('paper_core', '1″ (25 mm)'), $id('paper_origin') => $opt('paper_origin', 'Uzbekistan'),
            ]],
            [$other, 'pending', null, 1000, 'rolls', 100, 2300, [
                $id('paper_purpose') => $opt('paper_purpose', 'Receipt'), $id('paper_width') => 57, $id('paper_length') => 40,
                $id('paper_density') => 48, $id('paper_color') => $opt('paper_color', 'White'), $id('paper_core') => $opt('paper_core', '12 mm'),
            ]],
        ];

        foreach ($samples as [$owner, $status, $suffix, $qty, $unit, $moq, $price, $values]) {
            $listing = $service->save($owner, [
                'category_id' => $paper->id, 'name_suffix' => $suffix, 'quantity' => $qty, 'unit' => $unit,
                'price' => $price, 'price_on_request' => $price === null, 'currency' => 'UZS',
            ], $values);
            $listing->forceFill([
                'status' => $status, 'submitted_at' => now()->subHours(rand(2, 40)),
                'approved_at' => $status === 'approved' ? now()->subHour() : null,
                'active_until' => $status === 'approved' ? now()->addMonth() : null,
            ])->save();
        }
    }
}
