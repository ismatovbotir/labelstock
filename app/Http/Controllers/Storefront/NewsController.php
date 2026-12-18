<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Support\Seo;
use Illuminate\Contracts\View\View;

class NewsController extends Controller
{
    public function index(): View
    {
        $news = News::published()->latest('published_at')->paginate(12);
        $seo = Seo::content(__('News'), __('LabelStock news: new categories, features and the surplus label market in Uzbekistan.'), lroute('news.index'), page: 'news');
        if ($news->currentPage() > 1) {
            $seo['robots'] = 'noindex,follow';
        }

        return view('storefront.news.index', ['news' => $news, 'seo' => $seo]);
    }

    public function show(string $slug): View
    {
        $news = News::published()->where('slug', $slug)->firstOrFail();
        $more = News::published()->whereKeyNot($news->id)->latest('published_at')->limit(3)->get();

        return view('storefront.news.show', ['news' => $news, 'more' => $more, 'seo' => Seo::news($news)]);
    }
}
