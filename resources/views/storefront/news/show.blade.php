<x-layouts.storefront :seo="$seo">
<main class="container page">
  <nav class="crumb"><a href="{{ lroute('home') }}" wire:navigate>{{ __('Home') }}</a><span>/</span><a href="{{ lroute('news.index') }}" wire:navigate>{{ __('News') }}</a></nav>
  <article class="article">
    <time datetime="{{ $news->published_at->toDateString() }}">{{ $news->published_at->translatedFormat('j F Y') }}</time>
    <h1>{{ $news->t('title') }}</h1>
    @if ($news->imageUrl())<img class="article-img" src="{{ $news->imageUrl() }}" alt="{{ $news->t('title') }}">@endif
    <div class="prose">{!! $news->bodyHtml() !!}</div>
  </article>
  @if ($more->isNotEmpty())
    <section class="more-news">
      <h2>{{ __('More news') }}</h2>
      <div class="news-grid">
        @foreach ($more as $post)
          <a class="news-card" href="{{ lroute('news.show', $post->slug) }}" wire:navigate>
            <time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->translatedFormat('j F Y') }}</time>
            <h2>{{ $post->t('title') }}</h2>
          </a>
        @endforeach
      </div>
    </section>
  @endif
</main>
</x-layouts.storefront>
