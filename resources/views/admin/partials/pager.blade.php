{{-- Admin pagination (2026-12-18): Livewire buttons in the admin style, page numbers with gaps, "1–50 of 130". --}}
@if ($paginator->hasPages())
  @php $last = $paginator->lastPage(); $cur = $paginator->currentPage(); $pn = $paginator->getPageName(); @endphp
  <nav class="apager" aria-label="{{ __('Pages') }}">
    <span class="apager-info">{{ __(':from–:to of :total', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
    <div class="apager-btns">
      <button type="button" @disabled($paginator->onFirstPage()) wire:click="previousPage('{{ $pn }}')" wire:loading.attr="disabled" aria-label="{{ __('Previous') }}">←</button>
      @foreach (range(1, $last) as $page)
        @if ($page === 1 || $page === $last || abs($page - $cur) <= 1)
          <button type="button" @class(['on' => $page === $cur]) wire:key="pg-{{ $pn }}-{{ $page }}" wire:click="gotoPage({{ $page }}, '{{ $pn }}')" @if ($page === $cur) aria-current="page" @endif>{{ $page }}</button>
        @elseif ($page === 2 || $page === $last - 1)
          <span class="gap">…</span>
        @endif
      @endforeach
      <button type="button" @disabled(! $paginator->hasMorePages()) wire:click="nextPage('{{ $pn }}')" wire:loading.attr="disabled" aria-label="{{ __('Next') }}">→</button>
    </div>
  </nav>
@endif
