<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Seller;
use App\Services\ListingService;

/** Adds the demo thermal paper / tag listings to a demo database seeded before they existed. Runs once. */
class ThermalPaperSamplesSeeder extends DemoSeeder
{
    public function run(ListingService $service): void
    {
        $paper = Category::where('slug', 'thermal-paper')->first();
        $seller = Seller::where('slug', 'etiket-print')->first();
        $other = Seller::where('slug', 'samarkand-label')->first();
        if ($paper && $seller && $other && ! $paper->listings()->exists()) {
            $this->thermalPaper($service, $seller, $other);
        }
    }
}
