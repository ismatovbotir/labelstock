<div>
  @if ($isSuper)
    <div class="tabs">
      <a class="on" href="{{ route('admin.categories.show', $category_model) }}" wire:navigate>{{ __('Items') }}</a>
      <a href="{{ route('admin.categories.attributes', $category_model) }}" wire:navigate>{{ __('Parameters') }}</a>
    </div>
  @endif

  @if ($isSuper && $imagesListing)
    {{-- Super admin picks the item's photos from the site gallery. --}}
    <div class="tcard verify-card">
      <div class="tcard-head"><div><h2>{{ __('Photos for :name', ['name' => $imagesListing->t('name')]) }}</h2>
        <p>{{ __('Click a photo to add it or take it off. The first one is the main photo.') }} <a href="{{ route('admin.gallery') }}" wire:navigate>{{ __('Image gallery') }} →</a></p></div>
        <button class="btn btn-ghost btn-sm" wire:click="closeImages">{{ __('Done') }}</button></div>
      <div class="pad filters"><input class="input" type="search" wire:model.live.debounce.300ms="gallerySearch" placeholder="{{ __('Search by model…') }}"></div>
      <div class="pad gallery-grid picker">
        @php $chosen = $imagesListing->images->pluck('id')->all(); @endphp
        @forelse ($galleryImages as $img)
          <button type="button" wire:key="pick-{{ $img->id }}" wire:click="toggleImage({{ $img->id }})" @class(['g-item', 'on' => in_array($img->id, $chosen, true)])>
            <img src="{{ $img->url() }}" alt="{{ $img->title }}" loading="lazy">
            <span class="g-cap">@if (in_array($img->id, $chosen, true))<b>{{ array_search($img->id, $chosen, true) + 1 }}</b> @endif{{ $img->title }}</span>
          </button>
        @empty
          <div class="empty">{{ __('No matching photos. Add them in the image gallery.') }}</div>
        @endforelse
      </div>
    </div>
  @endif

  <div @class(['split split-wide' => ! $isSuper])>
    {{-- LEFT: items --}}
    <div class="tcard" style="min-width:0">
      <div class="tcard-head">
        <div><h2>{{ $isSuper ? __('All items') : __('My items') }}</h2>
          <p>{{ $isSuper ? __('Every seller’s items in this category.') : __('Your items in this category. Drafts and rejected items can be edited.') }}</p></div>
      </div>
      <div class="pad filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by name…') }}">
        <select class="select" wire:model.live="status">
          <option value="">{{ __('All statuses') }}</option>
          @foreach ($statuses as $s) <option value="{{ $s->value }}">{{ $s->label() }}</option> @endforeach
        </select>
        @if ($isSuper)
          <select class="select" wire:model.live="sellerFilter">
            <option value="">{{ __('All sellers') }}</option>
            @foreach ($sellers as $s) <option value="{{ $s->id }}">{{ $s->name }}</option> @endforeach
          </select>
        @endif
      </div>
      @if ($notice) <div class="pad" style="padding-top:0"><div class="flash">{{ $notice }}</div></div> @endif
      @if ($filterCount)
        <div class="pad" style="padding-top:0">
          <div class="form-filter">
            <span>⇢ {{ trans_choice('Filtered by :count field of the form|Filtered by :count fields of the form', $filterCount, ['count' => $filterCount]) }}
              · {{ trans_choice(':count matching batch|:count matching batches', $items->total(), ['count' => $items->total()]) }}</span>
            <button type="button" class="act" wire:click="clearFormFilter">{{ __('Show all') }}</button>
          </div>
        </div>
      @elseif (! $isSuper && ! $formFilter && ! $editingId)
        <div class="pad" style="padding-top:0"><div class="form-filter off">
          <span>{{ __('Showing all batches.') }}</span>
          <button type="button" class="act" wire:click="$set('formFilter', true)">{{ __('Filter by the form') }}</button></div></div>
      @endif

      {{-- The list keeps room for 15 batches (a full page), so the box and the pager don't jump with fewer. --}}
      <div @class(['items-list', 'items-list-seller' => ! $isSuper])>
      @if ($items->isEmpty())
        <div class="empty">{{ $filterCount ? __('No batch with these values yet. Save it as a new batch with the form.') : (auth()->user()->isSuperAdmin() ? __('No items from sellers in this category yet.') : __('No items yet. Add the first one with the form on the right.')) }}</div>
      @else
        <div class="adm-scroll"><table class="adm items-table">
          <thead><tr><th>{{ __('Listing') }}</th>@if ($isSuper)<th>{{ __('Seller') }}</th>@endif<th>{{ __('Qty') }}</th><th>{{ __('Price') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Status') }}</th>@if ($isSuper)<th></th>@endif</tr></thead>
          <tbody>
          @foreach ($items as $l)
            <tr wire:key="item-{{ $l->id }}" @class(['row-on' => $editingId === $l->id, 'row-out' => ! $l->in_stock])>
              <td><div style="font-weight:600">{{ $l->t('name') }}</div>
                <div class="mono" style="font-size:11px;color:var(--muted)">@if ($l->erp_code)<span title="{{ __('Code in your ERP / 1C') }}">1C/ERP: {{ $l->erp_code }}</span> · @endif{{ $l->updated_at->diffForHumans() }}</div>
                @if ($l->images->isNotEmpty())
                  <div class="row-thumbs">@foreach ($l->images->take(4) as $img)<img src="{{ $img->url() }}" alt="">@endforeach</div>
                @endif
                @if ($l->status->value === 'rejected' && $l->rejection_reason)<div class="err">{{ __('Admin') }}: {{ $l->rejection_reason }}</div>@endif
                @unless ($isSuper)
                  <div class="row-acts">
                    @if ($l->status->isEditableBySeller())
                      <button class="act act-view" wire:click="edit({{ $l->id }})">{{ __('Edit') }}</button>
                      <button class="act act-ok" wire:click="submit({{ $l->id }})">{{ __('Submit') }}</button>
                    @endif
                    @if ($l->status->value === 'approved')
                      <a class="act" href="{{ route('listings.show', $l->slug) }}" target="_blank">{{ __('View') }} ↗</a>
                    @endif
                    @if ($l->canBeProlonged())
                      <button class="act act-ok" wire:click="prolong({{ $l->id }})">🔄 {{ __('Prolong') }}</button>
                    @endif
                    @include('livewire.admin.partials.box-labels-button')
                  </div>
                  @if ($l->hasLifetime() && $l->active_until)
                    <div @class(['life', 'soon' => $l->active_until->lt(now()->addDays(config('labelstock.listing_lifetime.remind_days', 3)))])>
                      {{ $l->active_until->isPast() ? __('Ended :date', ['date' => $l->active_until->format('d.m.Y')]) : __('Live until :date', ['date' => $l->active_until->format('d.m.Y')]) }}</div>
                  @endif
                @endunless</td>
              @if ($isSuper)<td>{{ $l->seller->name }}</td>@endif
              @if ($isSuper)
                <td class="num">{{ number_format($l->quantity) }} {{ __($l->unit) }}</td>
                <td class="num">{{ $l->price_on_request ? __('On request') : number_format((float) $l->price, 0, '.', ' ').' '.$l->currency }}</td>
              @else
                {{-- quick edits: saved on change, no review needed --}}
                <td class="num"><div class="quick"><input class="input" type="number" min="0" step="1" value="{{ $l->quantity }}"
                      wire:change="setQuantity({{ $l->id }}, $event.target.value)" aria-label="{{ __('Quantity') }}"><span>{{ __($l->unit) }}</span></div>
                  @error("qty.{$l->id}") <div class="err">{{ $message }}</div> @enderror</td>
                <td class="num"><div class="quick"><input class="input" type="text" inputmode="decimal" value="{{ $l->price_on_request ? '' : rtrim(rtrim(number_format((float) $l->price, 2, '.', ''), '0'), '.') }}"
                      placeholder="{{ __('On request') }}" wire:change="setPrice({{ $l->id }}, $event.target.value)" aria-label="{{ __('Price') }}"><span>{{ $l->currency }}</span></div>
                  @error("price.{$l->id}") <div class="err">{{ $message }}</div> @enderror</td>
              @endif
              <td>
                @if ($isSuper)
                  <span @class(['st', 'st-approved' => $l->in_stock, 'st-expired' => ! $l->in_stock])>{{ $l->in_stock ? __('Available') : __('Out of stock') }}</span>
                @else
                  <button type="button" wire:click="toggleStock({{ $l->id }})" @class(['stock-toggle', 'on' => $l->in_stock])
                          title="{{ $l->in_stock ? __('Mark out of stock') : __('Mark available') }}">
                    <i></i>{{ $l->in_stock ? __('Available') : __('Out of stock') }}</button>
                @endif
              </td>
              <td><x-admin.status :status="$l->status" /></td>
              @if ($isSuper)
              <td><div class="acts">
                @unless ($category_model->isStock())
                  <button class="act act-view" wire:click="openImages({{ $l->id }})">🖼 {{ $l->images->count() }}</button>
                @endunless
                @if ($l->status->value === 'pending')
                  <button class="act act-ok" wire:click="approve({{ $l->id }})">{{ __('Approve') }}</button>
                @endif
                @if ($l->status->value === 'approved')
                  <a class="act" href="{{ route('listings.show', $l->slug) }}" target="_blank">↗</a>
                @endif
              </div></td>
              @endif
            </tr>
          @endforeach
          </tbody>
        </table></div>
        <div class="pad items-pager">{{ $items->links('admin.partials.pager') }}</div>
      @endif
      </div>
    </div>

    {{-- RIGHT: add / edit form (sellers only; the super admin reviews, never adds) --}}
    @unless ($isSuper)
    <form class="tcard side-form" wire:submit="save">
      <div class="tcard-head">
        <div><h2>{{ $editing ? __('Edit item') : __('New item') }}</h2>
          <p>{{ $editing ? $editing->t('name') : __('Fill the fields; the name and slug are generated.') }}</p></div>
        @if ($editing)<button type="button" class="btn btn-ghost btn-sm" wire:click="newItem">+ {{ __('New') }}</button>@endif
      </div>
      <div class="pad form-grid">
        @include('livewire.admin.partials.listing-steps', ['editingListing' => $editing, 'inlinePreview' => true, 'submitAction' => 'saveAndPublish'])
      </div>
    </form>
    @endunless
  </div>
</div>
