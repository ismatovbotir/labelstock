<x-layouts.storefront :seo="$seo">
<main class="container page">
  <nav class="crumb"><a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span>/</span>{{ __('News') }}</nav>
  <header class="page-head"><h1>{{ __('News') }}</h1></header>
  @if ($news->isEmpty())
    <p class="empty">{{ __('No news yet.') }}</p>
  @else
    <div class="news-grid">
      @foreach ($news as $post)
        <a class="news-card" href="{{ lroute('news.show', $post->slug) }}" wire:navigate>
          @if ($post->imageUrl())<img src="{{ $post->imageUrl() }}" alt="" loading="lazy">@endif
          <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time>
          <h2>{{ $post->t('title') }}</h2>
          <p>{{ $post->summary() }}</p>
        </a>
      @endforeach
    </div>
    @if ($news->hasPages())
      <nav class="pager" aria-label="{{ __('Pages') }}">
        @if ($news->previousPageUrl())<a href="{{ $news->previousPageUrl() }}" rel="prev">←</a>@endif
        <span class="mono">{{ $news->currentPage() }} / {{ $news->lastPage() }}</span>
        @if ($news->nextPageUrl())<a href="{{ $news->nextPageUrl() }}" rel="next">→</a>@endif
      </nav>
    @endif
  @endif
</main>
</x-layouts.storefront>
