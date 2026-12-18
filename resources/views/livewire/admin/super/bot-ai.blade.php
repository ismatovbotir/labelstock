<div class="botai">
  @if ($notice)<div class="flash" style="margin-bottom:14px">{{ $notice }}</div>@endif

  <div class="botai-stats">
    <div><b>{{ $stats['today'] }}</b><span>{{ __('questions today') }}</span></div>
    <div><b>{{ $stats['chats'] }}</b><span>{{ __('chats today') }}</span></div>
    <div><b>{{ $stats['failed'] }}</b><span>{{ __('not answered today') }}</span></div>
    <div><b>{{ $stats['month'] }}</b><span>{{ __('this month') }}</span></div>
    <div><b>≈ ${{ number_format($stats['cost'], 2) }}</b><span>{{ __('Claude cost this month') }}</span></div>
  </div>

  <div class="tcard" style="margin-bottom:16px">
    <div class="tcard-head"><div><h2>{{ __('AI answers in the bot') }}</h2>
      <p>{{ __('When someone writes a question to the LabelStock bot (not a button or a command), Claude answers from what LabelStock knows: the help texts, the FAQ, categories, the knowledge articles, your notes below and a live search of batches on sale.') }}</p></div></div>
    <div class="pad">
      <label class="botai-switch"><input type="checkbox" wire:model.live="enabled"> <b>{{ __('Answer questions with AI') }}</b>
        <small class="hint">{{ $model }} · {{ __(':n questions per chat a day, :m a day in all', ['n' => config('labelstock.ai.per_chat_per_day'), 'm' => config('labelstock.ai.per_day')]) }}</small></label>
      @unless (filled(config('services.anthropic.key')))
        <p class="hint" style="color:var(--danger,#c0392b)">{{ __('ANTHROPIC_API_KEY is not set in .env: questions will get the “can’t answer” message.') }}</p>
      @endunless
    </div>
  </div>

  <form class="tcard" style="margin-bottom:16px" wire:submit="saveNotes">
    <div class="tcard-head"><div><h2>{{ __('Teach the bot') }}</h2>
      <p>{{ __('Facts the bot should know that aren’t on the site yet: delivery, working hours, typical questions and the right answers. Write in any language, one fact per line. Never put passwords or private data here: the bot may repeat anything written here.') }}</p></div></div>
    <div class="pad">
      <textarea class="input" rows="8" wire:model="notes" placeholder="{{ __('e.g. Delivery inside Tashkent is arranged by the seller, usually the next day.') }}"></textarea>
      @error('notes')<div class="err">{{ $message }}</div>@enderror
      <div class="btn-row" style="margin-top:10px">
        <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
        <button type="button" class="btn btn-ghost btn-sm" wire:click="$toggle('showKnowledge')">
          {{ $showKnowledge ? __('Hide what the bot knows') : __('Show what the bot knows') }}</button>
        <small class="hint">{{ __(':n characters of knowledge', ['n' => number_format($knowledgeSize, 0, '.', ' ')]) }}</small>
      </div>
      @if ($knowledge)<pre class="botai-knowledge">{{ $knowledge }}</pre>@endif
    </div>
  </form>

  <div class="tcard">
    <div class="tcard-head"><div><h2>{{ __('Questions and answers') }}</h2>
      <p>{{ __('Read the ones it couldn’t answer well and add the missing facts to the notes above.') }}</p></div>
      <div class="btn-row">
        <input class="input" style="height:34px;width:200px" wire:model.live.debounce.400ms="q" placeholder="{{ __('Search') }}">
        <select class="input" style="height:34px;width:auto" wire:model.live="status">
          <option value="">{{ __('All') }}</option>
          @foreach (['answered' => __('Answered'), 'failed' => __('Failed'), 'limited' => __('Over the limit'), 'off' => __('AI was off')] as $k => $label)
            <option value="{{ $k }}">{{ $label }}</option>
          @endforeach
        </select>
      </div>
    </div>
    @forelse ($questions as $row)
      <div class="botai-row" wire:key="bq-{{ $row->id }}">
        <div class="botai-meta">
          <span class="botai-st st-{{ $row->status }}">{{ ['answered' => __('Answered'), 'failed' => __('Failed'), 'limited' => __('Over the limit'), 'off' => __('AI was off')][$row->status] ?? $row->status }}</span>
          {{ ['seller' => __('Seller'), 'buyer' => __('Buyer'), 'guest' => __('Visitor')][$row->role] ?? $row->role }} · {{ strtoupper($row->locale) }}
          · {{ $row->created_at->format('d.m H:i') }}
          @if ($row->input_tokens)· <span class="mono">{{ number_format($row->input_tokens + $row->output_tokens) }} tok</span>@endif
        </div>
        <div class="botai-q">❓ {{ $row->question }}</div>
        @if ($row->searches)<div class="botai-s">🔎 {{ implode(' · ', $row->searches) }}</div>@endif
        @if ($row->answer)<div class="botai-a">{{ $row->answer }}</div>@endif
        @if ($row->error)<div class="botai-s">⚠ {{ $row->error }}</div>@endif
      </div>
    @empty
      <p class="pad hint">{{ __('No questions yet. Write something to the bot to try it.') }}</p>
    @endforelse
    <div class="pad">{{ $questions->links('admin.partials.pager') }}</div>
  </div>
</div>
