<div>
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  @if ($editing)
    <form class="tcard" wire:submit="save" x-data="{ tab: '{{ array_key_first($locales) }}' }">
      <div class="tcard-head"><div><h2>{{ $editingId ? __('Edit news') : __('New post') }}</h2>
        <p>{{ __('Write in Uzbek, then fill the other languages yourself or with “Fill missing translations”.') }}</p></div>
        <button class="btn btn-ghost btn-sm" type="button" wire:click="translate" wire:loading.attr="disabled" wire:target="translate">✨ {{ __('Fill missing translations (Claude)') }}</button></div>
      <div class="pad form-grid">
        <div class="full lang-tabs">
          @foreach ($locales as $code => $name)
            <button type="button" x-on:click="tab = '{{ $code }}'" x-bind:class="{ on: tab === '{{ $code }}' }">{{ $name }}@if ($loop->first) *@endif</button>
          @endforeach
        </div>
        @foreach ($locales as $code => $name)
          <div class="full form-grid" x-show="tab === '{{ $code }}'" wire:key="news-{{ $code }}">
            <label class="field full"><span>{{ __('Title') }}@if ($loop->first) <em>*</em>@endif</span>
              <input class="input" wire:model="title.{{ $code }}" maxlength="200" lang="{{ $code }}">
              @error("title.$code") <span class="err">{{ $message }}</span> @enderror</label>
            <label class="field full"><span>{{ __('Short summary') }}</span>
              <input class="input" wire:model="excerpt.{{ $code }}" maxlength="300" lang="{{ $code }}" placeholder="{{ __('Shown in the news list; the start of the text is used if empty') }}"></label>
            <label class="field full"><span>{{ __('Text') }}@if ($loop->first) <em>*</em>@endif</span>
              <textarea class="input" rows="10" wire:model="body.{{ $code }}" lang="{{ $code }}" style="height:auto;padding:9px 11px"></textarea>
              <small class="hint">{{ __('Markdown: ## heading, - list item, **bold**, blank line between paragraphs.') }}
                {{ __('Picture: a line') }} <code>[[image:key|{{ __('caption') }}]]</code> {{ __('with the same key in every language.') }}</small>
              @error("body.$code") <span class="err">{{ $message }}</span> @enderror</label>
          </div>
        @endforeach
        <div class="full news-photos">
          <div class="np-head"><b>{{ __('Pictures in the text') }}</b>
            <small>{{ __('One picture per placeholder; it is shown in every language. Placeholders without a picture are not shown on the site.') }}</small></div>
          @forelse ($placeholders as $key => $ph)
            @php($file = $photos[$key] ?? null)
            @php($saved = $savedPhotos[$key] ?? null)
            @php($ai = $aiPhotos[$key] ?? null)
            <div class="np-row" wire:key="ph-{{ $key }}">
              <div class="np-thumb">
                @if ($file && method_exists($file, 'temporaryUrl'))
                  <img src="{{ $file->temporaryUrl() }}" alt="">
                @elseif ($ai)
                  <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ai) }}" alt="">
                @elseif ($saved)
                  <img src="{{ $saved->url() }}" alt="">
                @else
                  <span>{{ __('No picture') }}</span>
                @endif
              </div>
              <div class="np-info">
                <code>{{ $key }}</code>
                <span>{{ $ph['caption'] ?: '—' }}</span>
                @php($missing = array_diff(array_keys($locales), $ph['locales']))
                @if ($missing)<small class="err">{{ __('Missing in:') }} {{ implode(', ', array_map(fn ($l) => $locales[$l], $missing)) }}</small>@endif
                @error("photos.$key") <span class="err">{{ $message }}</span> @enderror
              </div>
              <div class="np-acts">
                <button class="btn btn-ghost btn-sm" type="button" wire:click="generatePhoto('{{ $key }}')" wire:loading.attr="disabled" wire:target="generateCover,generatePhoto">✨ {{ $ai ? __('Again') : __('AI') }}</button>
                <label class="btn btn-ghost btn-sm">{{ $file || $saved || $ai ? __('Replace') : __('Choose picture') }}
                  <input type="file" wire:model="photos.{{ $key }}" accept="image/png,image/jpeg,image/webp" hidden></label>
                @if ($file || $saved || $ai)<button class="btn btn-ghost btn-sm" type="button" wire:click="dropPhoto('{{ $key }}')">✕</button>@endif
                <span wire:loading wire:target="photos.{{ $key }}" class="hint">{{ __('Uploading…') }}</span>
                <span wire:loading wire:target="generatePhoto('{{ $key }}')" class="hint">✨ {{ __('Drawing… up to a minute') }}</span>
              </div>
            </div>
          @empty
            <small class="hint">{{ __('No picture placeholders in the text yet.') }}</small>
          @endforelse
        </div>
        <label class="field"><span>{{ __('Publish at') }}</span>
          <input class="input mono" type="datetime-local" wire:model="published_at">
          <small class="hint">{{ __('A future time publishes it later.') }}</small></label>
        <div class="field full"><span>{{ __('Cover image') }}</span>
          <div class="cover-pick">
            <div class="cover-thumb" wire:loading.class="busy" wire:target="generateCover">
              @if ($image && method_exists($image, 'temporaryUrl'))<img src="{{ $image->temporaryUrl() }}" alt="">
              @elseif ($coverUrl)<img src="{{ $coverUrl }}" alt="">
              @else<span>{{ __('No cover') }}</span>@endif
              <em wire:loading wire:target="generateCover">✨ {{ __('Drawing… up to a minute') }}</em>
            </div>
            <div class="cover-acts">
              <button class="btn btn-ghost btn-sm" type="button" wire:click="generateCover" wire:loading.attr="disabled" wire:target="generateCover,generatePhoto">✨ {{ $coverUrl ? __('Generate again (AI)') : __('Generate with AI') }}</button>
              <label class="btn btn-ghost btn-sm">{{ __('Upload') }}<input type="file" wire:model="image" accept="image/png,image/jpeg,image/webp" hidden></label>
              <small class="hint">{{ __('AI reads the article: Claude writes the picture description, the image service draws a realistic photo. Check it before saving.') }}</small>
              @if (! $aiReady)<small class="err">{{ __('AI pictures are off: set OPENAI_API_KEY in .env.') }}</small>@endif
            </div>
          </div>
          @error('image') <span class="err">{{ $message }}</span> @enderror
          @error('ai') <span class="err">{{ $message }}</span> @enderror</div>
        <label class="check full"><input type="checkbox" wire:model="is_active"> {{ __('Published (visible on the site)') }}</label>
        <div class="btn-row full">
          <button class="btn btn-primary btn-sm" type="submit">{{ __('Save') }}</button>
          <button class="btn btn-ghost btn-sm" type="button" wire:click="cancel">{{ __('Cancel') }}</button>
        </div>
      </div>
    </form>
  @else
    <div class="tcard">
      <div class="tcard-head"><div><h2>{{ __('News') }}</h2><p>{{ __('Posts on the site’s News page, in every language.') }}</p></div>
        <button class="btn btn-primary btn-sm" type="button" wire:click="create">+ {{ __('New post') }}</button></div>
      <table class="adm">
        <thead><tr><th>{{ __('Title') }}</th><th>{{ __('Publish at') }}</th><th>{{ __('Languages') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
        <tbody>
          @forelse ($items as $n)
            <tr wire:key="n-{{ $n->id }}">
              <td><b>{{ $n->t('title') }}</b></td>
              <td class="mono">{{ $n->published_at?->format('d.m.Y H:i') ?? '—' }}</td>
              <td class="mono">{{ collect($n->translationsOf('title'))->filter()->keys()->implode(' ') }}</td>
              <td>
                <button type="button" class="st {{ $n->isPublished() ? 'st-approved' : ($n->is_active ? 'st-pending' : 'st-draft') }}" wire:click="toggle({{ $n->id }})" title="{{ __('Show / hide') }}">
                  {{ $n->isPublished() ? __('Published') : ($n->is_active ? __('Scheduled') : __('Hidden')) }}</button>
              </td>
              <td class="acts">
                @if ($n->isPublished())<a class="btn btn-ghost btn-sm" href="{{ lroute('news.show', $n->slug, 'uz') }}" target="_blank">{{ __('Open') }}</a>@endif
                <button class="btn btn-ghost btn-sm" type="button" wire:click="edit({{ $n->id }})">{{ __('Edit') }}</button>
                <button class="btn btn-ghost btn-sm" type="button" wire:click="delete({{ $n->id }})" wire:confirm="{{ __('Delete this post?') }}">{{ __('Delete') }}</button>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="empty">{{ __('No news yet.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
      <div class="pad">{{ $items->links('admin.partials.pager') }}</div>
    </div>
  @endif
</div>
