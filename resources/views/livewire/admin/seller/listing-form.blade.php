<form class="split" wire:submit="save">
  <div style="display:flex;flex-direction:column;gap:22px;min-width:0">
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ $listing ? __('Edit listing') : __('Add listing') }}</h2><p>{{ __('Fields marked ★ build the listing name; the name and slug are generated.') }}</p></div></div>
      <div class="pad form-grid">
        @include('livewire.admin.partials.listing-steps', ['editingListing' => $listing, 'categories' => $categories, 'submitAction' => 'saveAndSubmit'])
      </div>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:16px;position:sticky;top:88px">
    @if ($this->fields->contains('type', \App\Enums\AttributeType::Size))
      <div class="tcard"><div class="pad">@include('livewire.admin.partials.layout-preview')</div></div>
    @endif
  </div>
</form>
