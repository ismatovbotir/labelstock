<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Support\SiteStats;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Tools → Statistics (2026-12-30): how many people visit and what they are interested in (App\Support\SiteStats). */
#[Layout('components.layouts.admin')]
class Statistics extends Component
{
    #[Url(except: 30)]
    public int $days = 30;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    public function render(): View
    {
        if (! in_array($this->days, SiteStats::PERIODS, true)) {
            $this->days = 30;
        }
        $stats = SiteStats::forDays($this->days);

        return view('livewire.admin.super.statistics', ['s' => $stats, 'bars' => $this->bars($stats['days']), 'periods' => SiteStats::PERIODS])
            ->title(__('Statistics'));
    }

    /** One bar a day, or a week for a year (365 bars would be too thin to read). @return list<array{label: string, visitors: int, views: int}> */
    private function bars(array $days): array
    {
        $size = count($days) > 100 ? 7 : 1;

        return array_map(function (array $chunk): array {
            $label = Carbon::parse($chunk[0]['date'])->format('d.m');

            return ['label' => count($chunk) > 1 ? $label.' – '.Carbon::parse(end($chunk)['date'])->format('d.m') : $label,
                'visitors' => array_sum(array_column($chunk, 'visitors')), 'views' => array_sum(array_column($chunk, 'views'))];
        }, array_chunk($days, $size));
    }
}
