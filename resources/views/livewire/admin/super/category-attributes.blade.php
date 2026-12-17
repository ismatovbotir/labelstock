<div>
<div class="tabs">
  <a href="{{ route('admin.categories.show', $category) }}" wire:navigate>{{ __('Items') }}</a>
  <a class="on" href="{{ route('admin.categories.attributes', $category) }}" wire:navigate>{{ __('Parameters') }}</a>
</div>
<div class="split">
  <div style="display:flex;flex-direction:column;gap:22px;min-width:0">

    <div class="name-preview">
      <div class="k">{{ __('Listing name pattern') }} · {{ $category->t('name') }}</div>
      <div class="v">
        {{ $category->t('listing_prefix') ?: $category->t('name') }}
        @foreach ($namePattern as $p)
          {{ $loop->first ? '' : '·' }} [{{ $p->t('name') }}]
        @endforeach
        · [{{ __("seller's suffix") }}]
      </div>
      <div class="s">{{ __('slug: auto-generated from the name, kept unique') }}</div>
    </div>

    @if ($inherited->isNotEmpty())
      <div class="tcard">
        <div class="tcard-head"><div><h2>{{ __('Inherited from :parent', ['parent' => $parent->t('name')]) }}</h2>
          <p>{{ __('Listings here have these fields too. Change them in the parent category.') }}</p></div>
          <a class="btn btn-ghost btn-sm" href="{{ route('admin.categories.attributes', $parent) }}" wire:navigate>{{ $parent->t('name') }} →</a></div>
        <div class="pad inherited-list">
          @foreach ($inherited as $a)
            <span class="name-pill" title="{{ $a->type->label() }}">{{ $a->t('name') }}@if ($a->in_name) ★@endif</span>
          @endforeach
        </div>
      </div>
    @endif

    <div class="tcard">
      <div class="tcard-head">
        <div><h2>{{ __('Attributes') }}</h2><p>{{ __('The fields sellers fill in when they list stock in this category.') }} {{ __(':count listing(s) in this category.', ['count' => $listingsCount]) }}</p></div>
      </div>
      @if ($fieldList->isEmpty())
        <div class="empty">{{ __('No attributes yet. Add the first one on the right.') }}</div>
      @else
        <table class="adm">
          <thead><tr><th>{{ __('Attribute') }}</th><th>{{ __('Type') }}</th><th>{{ __('Options / unit') }}</th><th>{{ __('Flags') }}</th><th>{{ __('In name') }}</th><th></th></tr></thead>
          <tbody>
          @foreach ($fieldList as $a)
            <tr wire:key="attr-{{ $a->id }}">
              <td><b>{{ $a->t('name') }}</b><div class="mono" style="font-size:11px;color:var(--muted)">{{ $a->code }}</div></td>
              <td>{{ $a->type->label() }}</td>
              <td>
                @if ($a->options->isNotEmpty())
                  <div class="attr-opts">@foreach ($a->options->take(6) as $o)<span>{{ $o->t('value') }}</span>@endforeach
                    @if ($a->options->count() > 6)<span>+{{ $a->options->count() - 6 }}</span>@endif</div>
                @elseif ($a->type->value === 'shape')
                  <a href="{{ route('admin.shapes') }}" wire:navigate class="mono" style="font-size:12px">{{ __('shape library') }} →</a>
                @else
                  <span class="mono">{{ $a->unit ?: '—' }}</span>
                @endif
              </td>
              <td class="mono" style="font-size:11px;color:var(--muted)">
                {{ $a->is_required ? __('required') : __('optional') }}<br>{{ $a->is_filterable ? __('filter') : __('no filter') }}
                @if ($a->isItemField())<br><span class="item-pill" title="{{ __('Identifies the global item') }}">{{ __('item') }}</span>@endif
                @if (($def = \App\Support\FieldDefaults::label($a)) !== null)<br><span class="def-pill" title="{{ __('Default value for new listings') }}">= {{ $def }}</span>@endif
              </td>
              <td>
                @if ($a->in_name)
                  @php $pos = $nameParts->search(fn ($p) => $p->id === $a->id); @endphp
                  <span class="name-pill">#{{ $pos + 1 }}</span>
                  <span class="order-btns">
                    <button type="button" wire:click="moveInName({{ $a->id }}, -1)" @disabled($pos === 0) title="{{ __('Earlier') }}">▲</button>
                    <button type="button" wire:click="moveInName({{ $a->id }}, 1)" @disabled($pos === $nameParts->count() - 1) title="{{ __('Later') }}">▼</button>
                  </span>
                @else
                  <span style="color:var(--faint)">—</span>
                @endif
              </td>
              <td><div class="acts">
                <button class="act act-view" wire:click="edit({{ $a->id }})">{{ __('Edit') }}</button>
                <button class="act act-no" wire:click="delete({{ $a->id }})" wire:confirm="{{ __('Delete this attribute? Values stored on listings are removed too.') }}">{{ __('Delete') }}</button>
              </div></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>

  <form class="tcard" wire:submit="save">
    <div class="tcard-head"><div><h2>{{ $editingId ? __('Edit attribute') : __('New attribute') }}</h2><p>{{ __('Write it in Uzbek, then let Claude fill the other languages.') }}</p></div></div>
    <div class="pad form-grid">
      <x-admin.i18n-input model="names" :label="__('Name')" required live placeholder="Masalan: Vtulka diametri" />
      <label class="field"><span>{{ __('Code') }} <em>*</em></span>
        <input class="input mono" wire:model="code">
        @error('code') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field"><span>{{ __('Type') }} <em>*</em></span>
        <select class="select" wire:model.live="type">
          @foreach ($types as $t) <option value="{{ $t->value }}">{{ $t->label() }}</option> @endforeach
        </select></label>

      @if (in_array($type, ['select', 'multiselect'], true))
        <div class="field full"><span>{{ __('Options') }} <em>*</em></span>
          <table class="opt-table">
            <thead><tr>@foreach ($locales as $code => $n)<th>{{ strtoupper($code) }}</th>@endforeach<th></th></tr></thead>
            <tbody>
            @foreach ($optionRows as $i => $row)
              <tr wire:key="opt-{{ $i }}-{{ $row['id'] ?? 'new' }}">
                @foreach ($locales as $code => $n)
                  <td><input class="input" wire:model="optionRows.{{ $i }}.{{ $code }}" lang="{{ $code }}"></td>
                @endforeach
                <td><button type="button" class="rm" wire:click="removeOption({{ $i }})" title="{{ __('Remove') }}">×</button></td>
              </tr>
              @error("optionRows.{$i}.uz") <tr><td colspan="5" class="err">{{ $message }}</td></tr> @enderror
            @endforeach
            </tbody>
          </table>
          @error('optionRows') <span class="err">{{ $message }}</span> @enderror
          <button type="button" class="btn btn-ghost btn-sm" style="align-self:flex-start" wire:click="addOption">+ {{ __('Add option') }}</button>
        </div>
      @elseif ($type === 'number')
        <label class="field full"><span>{{ __('Unit') }}</span>
          <input class="input" wire:model="unit" placeholder="mm, m, pcs"></label>
      @elseif ($type === 'shape')
        <div class="field full"><small>{{ __('Sellers pick from the active shapes in the label shape library.') }}</small></div>
      @endif

      <x-admin.translate-button :notice="$translateNotice" />

      <div class="field full" style="gap:8px">
        <label class="check"><input type="checkbox" wire:model="is_required"> {{ __('Required') }}</label>
        <label class="check"><input type="checkbox" wire:model="is_filterable"> {{ __('Filter on storefront') }}</label>
        <label class="check"><input type="checkbox" wire:model="in_name"> {{ __('Use in listing name') }}</label>
      </div>
      @if (in_array($type, ['select', 'multiselect', 'number', 'text'], true))
        @php
          $lc = app()->getLocale();
          // value = Uzbek text (what gets stored); label adds the current language when it differs.
          $optTexts = collect($optionRows)->filter(fn ($r) => trim((string) ($r['uz'] ?? '')) !== '')
              ->mapWithKeys(fn ($r) => [trim($r['uz']) => trim($r['uz']).(($t = trim((string) ($r[$lc] ?? ''))) !== '' && $t !== trim($r['uz']) ? ' · '.$t : '')]);
        @endphp
        <div class="field full"><span>{{ __('Default value for new listings') }}</span>
          @if ($type === 'select')
            <select class="select" wire:model="defaultValue">
              <option value="">{{ __('No default: the seller chooses') }}</option>
              @foreach ($optTexts as $t => $label)<option value="{{ $t }}">{{ $label }}</option>@endforeach
            </select>
          @elseif ($type === 'multiselect')
            <div class="attr-opts">
              @foreach ($optTexts as $t => $label)<label class="check"><input type="checkbox" wire:model="defaultValue" value="{{ $t }}"> {{ $label }}</label>@endforeach
            </div>
          @elseif ($type === 'number')
            <input class="input mono" wire:model="defaultValue" inputmode="decimal" placeholder="{{ __('No default') }}">
          @else
            <input class="input" wire:model="defaultValue" maxlength="120" placeholder="{{ __('No default') }}">
          @endif
          <small>{{ __('New listing forms start with this value; the seller can change it. Use it only for what is true for most stock, never for what tells batches apart (type, size…). Existing listings are not changed.') }}</small>
          @error('defaultValue') <span class="err">{{ $message }}</span> @enderror
        </div>
      @endif
      @if ($category->usesItems())
        <label class="field full"><span>{{ __('Item or batch') }}</span>
          <select class="select" wire:model.live="role">
            <option value="item">{{ __('Item: what the label is (shared by every seller)') }}</option>
            <option value="batch">{{ __('Batch: this lot only') }}</option>
          </select>
          <small>{{ __('Item parameters (size, shape, material, colour, adhesive, liner) define the global item; batches of the same item from every seller are shown together. Item parameters are always in step 1. After changing roles run: php artisan items:build') }}</small></label>
      @endif
      <label class="field full"><span>{{ __('Step in the seller\'s form') }}</span>
        <select class="select" wire:model="form_step">
          <option value="">{{ __('Automatic (name parts, required, size → step 1; others → step 2)') }}</option>
          <option value="1">1 · {{ __('What is it?') }}</option>
          <option value="2">2 · {{ __('Details') }}</option>
        </select>
        <small>{{ __('Step 1 holds what identifies the batch; after it the seller sees their batches with the same values.') }}</small></label>
      <div class="btn-row full">
        <button class="btn btn-primary btn-sm" type="submit">{{ $editingId ? __('Save changes') : __('Add attribute') }}</button>
        @if ($editingId) <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button> @endif
      </div>
    </div>
  </form>
</div>
</div>
