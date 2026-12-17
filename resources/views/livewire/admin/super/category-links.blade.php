<div class="links-page">
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  @php
    $catOptions = function ($categories) {
        $out = [];
        foreach ($categories as $c) {
            $out[$c->id] = $c->t('name');
            foreach ($c->children as $ch) { $out[$ch->id] = '— '.$ch->t('name'); }
        }
        return $out;
    };
    $cats = $catOptions($categories);
  @endphp

  <form class="tcard" wire:submit="add">
    <div class="tcard-head"><div><h2>{{ __('Related categories') }}</h2>
      <p>{{ __('Listing pages show a “Goes well with” block with items from the linked category, e.g. ribbons and thermal transfer printers on thermal transfer labels.') }}</p></div></div>
    <div class="pad link-form">
      <div class="link-side">
        <label class="field"><span>{{ __('On pages of') }} <em>*</em></span>
          <select class="select" wire:model.live="category_id">
            <option value="">—</option>
            @foreach ($cats as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
          </select>
          @error('category_id') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Only when') }}</span>
          <select class="select" wire:model="when_option_id" @disabled($whenGroups->isEmpty())>
            <option value="">{{ __('Any item of this category') }}</option>
            @foreach ($whenGroups as $g)
              <optgroup label="{{ $g['label'] }}">@foreach ($g['options'] as $id => $v)<option value="{{ $id }}">{{ $g['label'] }}: {{ $v }}</option>@endforeach</optgroup>
            @endforeach
          </select>
          @error('when_option_id') <span class="err">{{ $message }}</span> @enderror</label>
      </div>
      <div class="link-arrow" aria-hidden="true">→</div>
      <div class="link-side">
        <label class="field"><span>{{ __('Show') }} <em>*</em></span>
          <select class="select" wire:model.live="target_category_id">
            <option value="">—</option>
            @foreach ($cats as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
          </select>
          @error('target_category_id') <span class="err">{{ $message }}</span> @enderror</label>
        <label class="field"><span>{{ __('Only with') }}</span>
          <select class="select" wire:model="target_option_id" @disabled($targetGroups->isEmpty())>
            <option value="">{{ __('Any item of this category') }}</option>
            @foreach ($targetGroups as $g)
              <optgroup label="{{ $g['label'] }}">@foreach ($g['options'] as $id => $v)<option value="{{ $id }}">{{ $g['label'] }}: {{ $v }}</option>@endforeach</optgroup>
            @endforeach
          </select>
          @error('target_option_id') <span class="err">{{ $message }}</span> @enderror</label>
      </div>
      <div class="btn-row full"><button class="btn btn-primary btn-sm" type="submit">+ {{ __('Add link') }}</button></div>
    </div>
  </form>

  <div class="tcard" style="margin-top:16px">
    <div class="tcard-head"><div><h2>{{ __('Links') }}</h2></div></div>
    @forelse ($links as $group)
      <div class="pad link-group">
        <h3>{{ $group->first()->category->t('name') }}</h3>
        <ul class="link-list">
          @foreach ($group as $l)
            <li wire:key="link-{{ $l->id }}" @class(['off' => ! $l->is_active])>
              <span class="link-when">@if ($l->whenOption){{ $l->whenOption->attribute->t('name') }}: <b>{{ $l->whenOption->t('value') }}</b>@else{{ __('Any item') }}@endif</span>
              <span class="link-to">→ <b>{{ $l->targetCategory->t('name') }}</b>@if ($l->targetOption) · {{ $l->targetOption->attribute->t('name') }}: {{ $l->targetOption->t('value') }}@endif</span>
              <span class="acts">
                <button type="button" class="st {{ $l->is_active ? 'st-approved' : 'st-draft' }}" wire:click="toggle({{ $l->id }})">{{ $l->is_active ? __('On') : __('Off') }}</button>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="delete({{ $l->id }})" wire:confirm="{{ __('Delete this link?') }}">{{ __('Delete') }}</button>
              </span>
            </li>
          @endforeach
        </ul>
      </div>
    @empty
      <div class="empty">{{ __('No links yet.') }}</div>
    @endforelse
  </div>
</div>
