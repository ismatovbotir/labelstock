<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Seller;

use App\Http\Controllers\Controller;
use App\Jobs\MakeBoxLabelsPdf;
use App\Models\Listing;
use App\Support\BotLocale;
use App\Support\BoxLabels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

/**
 * "Box labels" in the cabinet opened from Telegram (printing and downloads don't work in the web app): the PDF is made on the
 * server and sent to the seller's chat, step by step from the queue (MakeBoxLabelsPdf → SendBoxLabelsPdf).
 */
class BoxLabelsToTelegramController extends Controller
{
    public function __invoke(Listing $listing): RedirectResponse
    {
        Gate::authorize('updateStock', $listing);
        abort_unless(BoxLabels::applies($listing), 404);
        $chat = (string) auth()->user()->telegram_chat_id;
        abort_if($chat === '', 409, __('Connect Telegram first.'));

        if (Cache::add('tg:boxpdf:'.$listing->id.':'.$chat, 1, now()->addMinutes(3))) {
            MakeBoxLabelsPdf::start($listing, $chat, BotLocale::for($chat, auth()->user()));
        }

        return back()->with('status', '⏳ '.__('Making the PDF: it comes to your Telegram chat within a minute or two.'));
    }
}
