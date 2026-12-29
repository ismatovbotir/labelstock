{{--
  Seller's listing form in steps (shared by the category page and the full-page form):
  1 What is it? (fields that identify the batch) · 2 Details · 3 Quantity and price · 4 Check and send.
  New items go step by step ("Next" checks the step); an existing item opens every step as a tab.
  Needs: $editingListing (?Listing), $previewNames, $previewSlug, $slugTaken; optional $categories (category picker),
  $sameBatches (the seller's batches with the same specs), $inlinePreview (drawings inside the form).
--}}
@php
  $steps = $this->steps;
  $keys = array_keys($steps);
  $pos = array_search($formStep, $keys, true);
  $isLast = $formStep === 4;
  $sameBatches = $sameBatches ?? collect();
@endphp
<div class="full form-steps" x-data x-on:form-step.window="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
  <ol class="fs-nav" aria-label="{{ __('Steps') }}">
    @foreach ($steps as $n => $title)
      @php $open = $this->canOpenStep($n); @endphp
      <li @class(['on' => $formStep === $n, 'done' => $n < $formStep || ($editingListing && $formStep !== $n)])>
        <button type="button" wire:click="goStep({{ $n }})" @disabled(! $open) @if ($formStep === $n) aria-current="step" @endif>
          <b>{{ $loop->iteration }}</b><span>{{ $title }}</span>
        </button>
      </li>
    @endforeach
  </ol>
</div>

@if ($inlinePreview ?? false)
  @include('livewire.admin.partials.layout-preview')
@endif

@switch($formStep)
  @case(1)
    @if (isset($categories))
      <label class="field full"><span>{{ __('Category') }} <em>*</em></span>
        <select class="select" wire:model.live="category_id" @disabled($editingListing)>
          @foreach ($categories as $c) <option value="{{ $c->id }}">{{ $c->t('name') }}</option> @endforeach
        </select>
        @error('category_id') <span class="err">{{ $message }}</span> @enderror</label>
    @endif
    {{-- soliq.uz codes for invoices (ESF): optional, at the top so sellers who have them fill them first. --}}
    <div class="full tax-codes">
      <label class="field"><span>{{ __('Class code (MXIK)') }}</span>
        <input class="input mono" wire:model.blur="class_code" inputmode="numeric" maxlength="23" placeholder="17 {{ __('digits') }}" autocomplete="off">
        @error('class_code') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Package code') }}</span>
        <input class="input mono" wire:model.blur="package_code" inputmode="numeric" maxlength="24" autocomplete="off">
        @error('package_code') <span class="err">{{ $message }}</span> @enderror</label>
      <small class="hint">{{ __('Optional, for soliq.uz invoices (ESF). Find the codes at') }} <a href="https://tasnif.soliq.uz" target="_blank" rel="noopener">tasnif.soliq.uz</a>.</small>
      <label class="field full"><span>{{ __('Code in your ERP / 1C') }}</span>
        <input class="input mono" wire:model.blur="erp_code" maxlength="64" autocomplete="off" placeholder="{{ __('optional') }}">
        @error('erp_code') <span class="err">{{ $message }}</span> @enderror
        <small class="hint">{{ __('Your own code for this item in your accounting system (1C, ERP…). Only you see it; buyers don\'t.') }}</small></label>
    </div>
    @if ($this->category?->usesItems())
      @include('livewire.admin.partials.item-picker')
    @endif
    @forelse ($this->fieldsOfStep(1) as $a)
      @continue(! $this->showsField($a))
      @if ($itemId && $a->isItemField())
        {{-- Picked item: its parameters are fixed. --}}
        <fieldset class="locked-field" disabled>@include('livewire.admin.partials.attribute-field', ['a' => $a])</fieldset>
      @else
        @include('livewire.admin.partials.attribute-field', ['a' => $a])
      @endif
    @empty
      <div class="full hint">{{ __('This category has no attributes yet.') }}</div>
    @endforelse
    @break

  @case(2)
    @if ($sameBatches->isNotEmpty())
      <div class="full same-batches" role="status">
        <b>⚠ {{ trans_choice('You already have :count batch with these specs.|You already have :count batches with these specs.', $sameBatches->count(), ['count' => $sameBatches->count()]) }}</b>
        <span>{{ __('If it is the same stock, update its quantity instead of listing it twice.') }}</span>
        <ul>
          @foreach ($sameBatches as $b)
            <li wire:key="same-{{ $b->id }}"><span>{{ $b->t('name') }} · {{ number_format($b->quantity, 0, '.', ' ') }} {{ __($b->unit) }}</span>
              <button type="button" class="btn btn-ghost btn-sm" wire:click="edit({{ $b->id }})">{{ __('Update this one') }}</button></li>
          @endforeach
        </ul>
      </div>
    @endif
    @foreach ($this->fieldsOfStep(2) as $a)
      @continue(! $this->showsField($a))
      @include('livewire.admin.partials.attribute-field', ['a' => $a])
    @endforeach
    @break

  @case(3)
    @if ($sameBatches->isNotEmpty() && ! isset($steps[2]))
      <div class="full same-batches" role="status"><b>⚠ {{ trans_choice('You already have :count batch with these specs.|You already have :count batches with these specs.', $sameBatches->count(), ['count' => $sameBatches->count()]) }}</b></div>
    @endif
    <label class="field"><span>{{ $this->singlePrice ? __('In stock') : __('Quantity') }} <em>*</em></span>
      <input class="input" type="number" min="1" wire:model.live.debounce.500ms="quantity">
      @if ($this->singlePrice)<small class="hint">{{ __('For information: buyers see how many you have.') }}</small>@endif
      @error('quantity') <span class="err">{{ $message }}</span> @enderror</label>
    @if (count($this->quantityUnits) > 1)
    <label class="field"><span>{{ __('Unit') }} <em>*</em></span>
      <select class="select" wire:model.live="unit">@foreach ($this->quantityUnits as $u)<option value="{{ $u }}">{{ __($u) }}</option>@endforeach</select></label>
    @else
    <div class="field"><span>{{ __('Unit') }}</span><div class="input fixed-unit">{{ __($unit) }}</div></div>
    @endif
    {{-- Packing right under the amount: the minimum order (e.g. in boxes) and the other units' prices use it. --}}
  @if ($this->packingFields)
    <div class="field full packing packing-top">
      <small class="hint">{{ $this->isStock
        ? __('Packing (optional): rolls in a box and so on. Used to suggest the prices of the other units.')
        : __('How many in one box (optional). With more than 1, a box price appears below.') }}</small>
      @foreach ($this->packingFields as $f => $label)
        <label wire:key="pack-{{ $f }}"><input id="pack-{{ $f }}" class="input mono" type="number" min="1" wire:model.live.debounce.400ms="{{ $f }}" placeholder="—"><span>{{ $label }}</span></label>
      @endforeach
      @foreach (array_keys($this->packingFields) as $f) @error($f) <span class="err">{{ $message }}</span> @enderror @endforeach
    </div>
  @endif
    @include('livewire.admin.partials.price-fields')
    @break

  @default
    <div class="full name-preview">
      <div class="k">{{ __('Listing name') }}</div>
      @forelse ($previewNames as $code => $n)
        <div class="v" lang="{{ $code }}" @unless ($code === app()->getLocale()) style="font-size:13.5px;font-weight:600;color:var(--muted)" @endunless>{{ $n }}</div>
      @empty
        <div class="v">—</div>
      @endforelse
      <div class="s">/{{ $previewSlug }}</div>
      @if ($previewSlug !== '')
        <div @class(['slug-state', 'taken' => $slugTaken])>{{ $slugTaken
          ? __('A listing with this name already exists, so the link gets a number. Add a name suffix to tell them apart.')
          : __('Unique: no other listing has this name.') }}</div>
      @endif
    </div>
    <label class="field full"><span>{{ __('Name suffix') }}</span>
      <input class="input" wire:model.live.debounce.300ms="name_suffix" maxlength="60" placeholder="{{ __('e.g. Batch A, Tashkent warehouse') }}">
      <small>{{ __('Short text to tell your similar listings apart.') }}</small>
      @error('name_suffix') <span class="err">{{ $message }}</span> @enderror</label>
    @if ($this->sellsByTerms)
    <label class="field full"><span>{{ __('How you sell') }} <em>*</em></span>
      <select class="select" wire:model.live="sell_by">
        @foreach (\App\Support\SellTerms::OPTIONS as $t)<option value="{{ $t }}">{{ \App\Support\SellTerms::label($t, $this->isFanfold()) }}</option>@endforeach
      </select>
      <small>{{ __('The smallest amount a buyer can take from this batch.') }}</small>
      @error('sell_by') <span class="err">{{ $message }}</span> @enderror</label>
    @endif
    <label class="field full"><span>{{ __('Notes for buyers') }}</span>
      <textarea class="textarea" wire:model="description" maxlength="2000" placeholder="{{ __('Storage conditions, packaging, pickup location…') }}"></textarea>
      @error('description') <span class="err">{{ $message }}</span> @enderror</label>
    <dl class="full step-summary">
      <dt>{{ __('Quantity') }}</dt><dd>{{ is_numeric($quantity) ? number_format((int) $quantity, 0, '.', ' ') : '—' }} {{ __($unit) }}</dd>
      @if ($this->sellsByTerms)<dt>{{ __('How you sell') }}</dt><dd>{{ \App\Support\SellTerms::label($sell_by, $this->isFanfold()) }}</dd>@endif
      <dt>{{ __('Price') }}</dt><dd>{{ (is_numeric($price) ? \App\Support\Packing::money((float) $price, $currency).' '.$currency.' '.__('per :unit', ['unit' => __('unit.'.$unit)]) : '—') }}</dd>
    </dl>
    @php $life = $this->lifetimeInfo($editingListing); @endphp
    {{-- Free categories (labels, paper): only the batch life; the paid period matters only in paid categories. --}}
    @if ($life['life'] || $life['paidCategory'])
    <div class="full lifetime" role="note">
      <b>{{ __('How long buyers see it') }}</b>
      <ul>
        @if ($life['life'])
          <li><span>{{ __('Batch life: :n month', ['n' => config('labelstock.listing_lifetime.months', 1)]) }}</span>
            <b>{{ $life['lifeFromApproval'] ? '≈ ' : '' }}{{ $life['life']->format('d.m.Y') }}</b>
            <small>{{ $life['lifeFromApproval'] ? __('counted from approval; we remind you in Telegram 3 days before, prolong in one tap') : __('prolong it from the list or the Telegram reminder') }}</small></li>
        @endif
        @if ($life['trialStarts'] ?? false)
        <li><span>{{ __('Free period') }}</span>
          <b>{{ trans_choice(':count month|:count months', (int) config('labelstock.subscription.trial_months'), ['count' => (int) config('labelstock.subscription.trial_months')]) }}</b>
          <small>{{ __('starts when this batch is approved; after it, :price so\'m a month', ['price' => number_format((int) config('labelstock.subscription.price'), 0, '.', ' ')]) }}</small></li>
        @elseif ($life['paidCategory'])
        <li><span>{{ __('Your paid period') }}</span>
          <b>{{ $life['paidUntil']?->format('d.m.Y') ?? '—' }}</b>
          <small>{{ __('after it ends the batch is hidden until you pay') }}</small></li>
        @endif
      </ul>
      @if ($life['until'] && $life['paidCategory'] && $life['life'])<div class="until">{{ __('Shown to buyers until') }}: <b>{{ $life['until']->format('d.m.Y') }}</b></div>@endif
    </div>
    @endif
    @if ($editingListing?->rejection_reason)
      <div class="full err">{{ __("Admin's note") }}: {{ $editingListing->rejection_reason }}</div>
    @endif
@endswitch

{{-- What is missing, field by field; a click takes the seller to the field. --}}
@if ($errors->any())
  @php
    // One line per field: "values.2.w" (size width) is covered by "values.2".
    $all = $errors->messages();
    $missing = collect($all)->reject(fn ($m, $k) => collect(array_keys($all))->contains(fn ($p) => $p !== $k && str_starts_with($k, $p.'.')));
  @endphp
  <div class="full step-errors" role="alert">
    <b>⚠ {{ trans_choice('To continue, fill in or fix :count field:|To continue, fill in or fix :count fields:', $missing->count(), ['count' => $missing->count()]) }}</b>
    <ul>
      @foreach ($missing as $key => $msgs)
        <li><button type="button" x-on:click="const el = [...document.querySelectorAll('input, select, textarea')].find(e => [...e.attributes].some(at => at.name.startsWith('wire:model') && at.value === @js($key))); (el || document.querySelector('.content .err'))?.closest('.field, .price-tool, label, .multi-pick')?.scrollIntoView({ behavior: 'smooth', block: 'center' }); el?.focus({ preventScroll: true })">{{ $msgs[0] }}</button></li>
      @endforeach
    </ul>
  </div>
@endif

<div class="btn-row full step-buttons">
  @if ($pos > 0)
    <button type="button" class="btn btn-ghost btn-sm" wire:click="previousStep">← {{ __('Back') }}</button>
  @endif
  <span x-data x-on:form-errors.window="$event.detail.count && $nextTick(() => document.querySelector('.content .err')?.closest('.field, .price-tool, label')?.scrollIntoView({ behavior: 'smooth', block: 'center' }))"></span>
  <span class="spacer"></span>
  @if ($editingListing)
    <button class="btn btn-ghost btn-sm" type="submit">{{ __('Save changes') }}</button>
  @endif
  @if (! $isLast)
    <button type="button" class="btn btn-dark btn-sm" wire:click="nextStep" wire:loading.attr="disabled" wire:target="nextStep">{{ __('Next') }}: {{ $steps[$keys[$pos + 1]] }} →</button>
  @else
    @unless ($editingListing)
      <button class="btn btn-ghost btn-sm" type="submit">{{ __('Save draft') }}</button>
    @endunless
    @if (! $editingListing || $editingListing->status->isEditableBySeller())
      <button class="btn btn-primary btn-sm" type="button" wire:click="{{ $submitAction }}">{{ __('Submit for review') }}</button>
    @endif
  @endif
</div>
