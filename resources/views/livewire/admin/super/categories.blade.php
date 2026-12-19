<div class="split">
  <div class="tcard">
    <div class="tcard-head">
      <div><h2>{{ __('All categories') }}</h2><p>{{ __('Each category is a menu item in the sidebar. Open one to manage its attributes.') }}</p></div>
    </div>
    @error('delete') <div class="pad err">{{ $message }}</div> @enderror
    <table class="adm">
      <thead><tr><th>{{ __('Category') }}</th><th>{{ __('Languages') }}</th><th>{{ __('Attributes') }}</th><th>{{ __('Listings') }}</th><th></th></tr></thead>
      <tbody>
      @foreach ($categories as $c)
        <tr wire:key="cat-{{ $c->id }}">
          <td>
            @if ($c->parent_id)<span class="sub-mark">└</span>@endif
            <a href="{{ route('admin.categories.show', $c) }}" wire:navigate style="font-weight:600">{{ $c->t('name') }}</a>
            @if ($c->is_primary) <span class="name-pill">{{ __('main') }}</span> @endif
            @unless ($c->parent_id) <span @class(['st', 'st-pending' => $c->isStock(), 'st-sold' => ! $c->isStock()])>{{ $c->saleMode()->label() }}</span>
              <span @class(['st', 'st-approved' => ! $c->requires_subscription, 'st-draft' => $c->requires_subscription])>{{ $c->requires_subscription ? __('Paid category') : __('Free') }}</span> @endunless
            @unless ($c->is_active) <span class="st st-draft">{{ __('hidden') }}</span> @endunless
            <div class="mono" style="font-size:11px;color:var(--muted)">/{{ $c->slug }}</div>
          </td>
          <td class="mono" style="font-size:11px">
            @foreach ($c->translationsOf('name') as $code => $v)
              <span style="color: {{ $v !== '' ? 'var(--ok)' : 'var(--faint)' }}">{{ strtoupper($code) }}</span>
            @endforeach
          </td>
          <td class="num">{{ $c->attributes_count }}</td>
          <td class="num">{{ $c->listings_count }}</td>
          <td><div class="acts">
            <button class="act act-view" wire:click="edit({{ $c->id }})">{{ __('Edit') }}</button>
            <button class="act act-no" wire:click="delete({{ $c->id }})" wire:confirm="{{ __('Delete this category and its attributes?') }}">{{ __('Delete') }}</button>
          </div></td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>

  <form class="tcard" wire:submit="save">
    <div class="tcard-head"><div><h2>{{ $editingId ? __('Edit category') : __('New category') }}</h2><p>{{ __('Write it in Uzbek, then let Claude fill the other languages.') }}</p></div></div>
    <div class="pad form-grid">
      <x-admin.i18n-input model="names" :label="__('Name')" required live placeholder="Masalan: TSD terminallar" />
      <x-admin.i18n-input model="prefixes" :label="__('Listing name prefix')" placeholder="Masalan: Etiketka" />
      <label class="check full"><input type="checkbox" wire:model="prefix_in_name"> {{ __('Start listing names with this word (or the category name). Off: names start with the first name part, e.g. “Battery · DT50”.') }}</label>
      <x-admin.translate-button :notice="$translateNotice" />
      <label class="field full"><span>{{ __('Parent category') }}</span>
        <select class="select" wire:model.live="parent_id">
          <option value="">{{ __('— none (top level) —') }}</option>
          @foreach ($parents as $p) <option value="{{ $p->id }}">{{ $p->t('name') }}</option> @endforeach
        </select>
        <small>{{ __('A sub-category inherits every field of its parent and adds its own.') }}</small>
        @error('parent_id') <span class="err">{{ $message }}</span> @enderror</label>
      @if ($parent_id)
        <div class="field full"><span>{{ __('How listings are sold') }}</span>
          <small>{{ __('A sub-category sells the same way as its parent, and is free or paid like its parent.') }}</small></div>
      @else
        <label class="field full"><span>{{ __('How listings are sold') }} <em>*</em></span>
          <select class="select" wire:model="sale_mode">
            @foreach ($saleModes as $m) <option value="{{ $m->value }}">{{ $m->label() }}</option> @endforeach
          </select>
          <small>{{ __('Surplus stock: lots in rolls or boxes, live 1 month and prolonged by the seller. Regular sale: products in pieces, no time limit.') }}</small></label>
        <label class="check full"><input type="checkbox" wire:model="uses_items"> {{ __('Global items: listings are batches of shared items (labels); mark item parameters in the Parameters tab') }}</label>
        <label class="check full"><input type="checkbox" wire:model="requires_subscription"> {{ __('Paid category: listings are shown only while the seller\'s subscription is active') }}</label>
      @endif
      <label class="field full"><span>{{ __('Slug') }} <em>*</em></span>
        <input class="input mono" wire:model="slug">
        @error('slug') <span class="err">{{ $message }}</span> @enderror</label>
      <label class="field full"><span>{{ __('Default class code (MXIK)') }}</span>
        <input class="input mono" wire:model="default_class_code" inputmode="numeric" maxlength="23" placeholder="17 {{ __('digits') }}" autocomplete="off">
        @error('default_class_code') <span class="err">{{ $message }}</span> @enderror
        <small>{{ __('New listings in this category start with this code; the seller can change it. Empty in a sub-category: the parent\'s code is used.') }} <a href="https://tasnif.soliq.uz" target="_blank" rel="noopener">tasnif.soliq.uz</a></small></label>
      <label class="field full"><span>{{ __('Default package code') }}</span>
        <input class="input mono" wire:model="default_package_code" inputmode="numeric" maxlength="26" placeholder="1–20 {{ __('digits') }}" autocomplete="off">
        @error('default_package_code') <span class="err">{{ $message }}</span> @enderror
        <small>{{ __('The package code that goes with the class code above. Empty in a sub-category: the parent\'s is used, unless the sub-category has its own class code.') }}</small></label>
      <label class="field"><span>{{ __('Sort') }}</span><input class="input" type="number" wire:model="sort" min="0"></label>
      <div class="field" style="justify-content:flex-end;gap:8px">
        <label class="check"><input type="checkbox" wire:model="is_primary"> {{ __('Main product') }}</label>
        <label class="check"><input type="checkbox" wire:model="is_active"> {{ __('Active') }}</label>
      </div>
      <div class="btn-row full">
        <button class="btn btn-primary btn-sm" type="submit">{{ $editingId ? __('Save changes') : __('Add category') }}</button>
        @if ($editingId) <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button> @endif
      </div>
    </div>
  </form>
</div>
