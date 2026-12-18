{{-- Price tool: price per unit (required), packing, and optional own prices for the other units with suggestions. --}}
@unless ($price_on_request)
  @php $preview = $this->pricePreview; @endphp
  <div class="field full price-tool">
    <span>{{ __('Prices') }}</span>


    <div class="price-rows">
      @foreach ($this->priceUnits as $u)
        @php $row = $preview['units'][$u] ?? null; @endphp
        <label @class(['price-line', 'main' => $u === $unit]) wire:key="price-{{ $u }}-{{ $u === $unit ? 'main' : 'own' }}">
          <span class="for">{{ $this->singlePrice ? __('Sell price') : __('Price for 1 :unit', ['unit' => __('unit.'.$u)]) }} @if ($u === $unit)<em>*</em>@endif</span>
          @if ($u === $unit)
            <input class="input mono" type="number" step="0.01" min="0" wire:model.live.debounce.400ms="price" placeholder="{{ $this->priceHints[$u] ?? '0' }}">
          @else
            <input class="input mono" type="number" step="0.01" min="0" wire:model.live.debounce.400ms="unit_prices.{{ $u }}"
                   placeholder="{{ $this->priceHints[$u] ?? __('optional') }}" title="{{ $this->priceHints[$u] ?? '' }}">
          @endif
          <span class="cur">{{ $currency }}</span>
        </label>
      @endforeach
      {{-- The whole batch: type a total and the price per unit is worked out (total ÷ quantity). Not for equipment. --}}
      @unless ($this->singlePrice)
      <label class="price-line batch" wire:key="price-batch">
        <span class="for">{{ __('Price for the whole batch') }}@if (is_numeric($quantity) && (int) $quantity > 0) <small>({{ number_format((int) $quantity, 0, '.', ' ') }} {{ __($unit) }})</small>@endif</span>
        <input class="input mono" type="text" inputmode="decimal" wire:model.live.debounce.600ms="batch_price"
               placeholder="{{ $preview ? '≈ '.\App\Support\Packing::money($preview['batch'], $currency) : __('or type the total here') }}" title="{{ __('Type the total and the price per unit is worked out') }}">
        <span class="cur">{{ $currency }}</span>
      </label>
      @endunless
      <label class="price-line" wire:key="price-currency"><span class="for">{{ __('Currency') }}</span>
        <select class="select" wire:model.live="currency"><option>UZS</option><option>USD</option></select></label>
    </div>
    @error('price') <span class="err">{{ $message }}</span> @enderror
    @error('unit_prices.*') <span class="err">{{ $message }}</span> @enderror

  </div>
@endunless
