{{-- Livewire pagination in the mockup's style. --}}
@if ($paginator->hasPages())
  @php $last = $paginator->lastPage(); $cur = $paginator->currentPage(); @endphp
  <nav class="pager" aria-label="{{ __('Pages') }}">
    <a href="#" @class(['dis' => $paginator->onFirstPage()]) wire:click.prevent="previousPage" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="{{ __('Previous') }}">←</a>
    @foreach (range(1, $last) as $page)
      @if ($page === 1 || $page === $last || abs($page - $cur) <= 1)
        <a href="#" @class(['on' => $page === $cur]) wire:click.prevent="gotoPage({{ $page }})" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" @if ($page === $cur) aria-current="page" @endif>{{ $page }}</a>
      @elseif ($page === 2 || $page === $last - 1)
        <span class="gap">…</span>
      @endif
    @endforeach
    <a href="#" @class(['dis' => ! $paginator->hasMorePages()]) wire:click.prevent="nextPage" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="{{ __('Next') }}">→</a>
  </nav>
@endif
