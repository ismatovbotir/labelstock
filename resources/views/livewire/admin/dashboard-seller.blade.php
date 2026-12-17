<div style="display:contents">
  @php $state = $seller->subscriptionState(); $until = $seller->paid_until?->translatedFormat('j F Y'); @endphp
  @if ($seller->status === 'pending')
    <div class="sub-banner expired"><span>{!! __('<b>Your company is being verified.</b> The LabelStock admin checks your INN and VAT status. You can prepare listings now; buyers see them once you are verified.') !!}</span></div>
  @elseif ($seller->status === 'blocked')
    <div class="sub-banner expired"><span>{!! __('<b>Your account is blocked.</b> Buyers can’t see your listings. Contact the LabelStock admin.') !!}</span></div>
  @endif
  <div class="sub-banner {{ $state }}">
    <span>
      @if ($state === 'not_started')
        {!! __('Labels and thermal paper are free. Other categories: <b>:months free months</b> start when your first listing there is approved, then :price so\'m per month.', ['months' => (int) config('labelstock.subscription.trial_months'), 'price' => e($price)]) !!}
      @elseif ($state === 'trial')
        {!! __('Free trial until <b>:date</b>. After that: :price so\'m per month.', ['date' => e($until), 'price' => e($price)]) !!}
      @elseif ($state === 'active')
        {!! __('Subscription paid until <b>:date</b>.', ['date' => e($until)]) !!}
      @else
        {!! __('<b>Subscription ended :date.</b> Your listings in paid categories are hidden from buyers until you pay :price so\'m. Labels stay visible: listing them is free.', ['date' => e($until), 'price' => e($price)]) !!}
      @endif
    </span>
    @if (! in_array($state, ['active', 'not_started'], true)) <span class="mono" style="font-size:12px">{{ __('To pay, contact the LabelStock admin.') }}</span> @endif
  </div>

  <div class="kpis">
    @foreach (['draft' => __('Drafts'), 'pending' => __('In review'), 'approved' => __('Live'), 'rejected' => __('Needs changes')] as $key => $label)
      <div class="kpi"><div class="k">{{ $label }}</div>
        <div class="n">@if ($key === 'approved')<em>{{ $counts[$key] ?? 0 }}</em>@else{{ $counts[$key] ?? 0 }}@endif</div>
        <div class="d"><a href="{{ route('admin.listings', ['status' => $key]) }}" wire:navigate>{{ __('View') }} →</a></div></div>
    @endforeach
  </div>

  <div class="tcard">
    <div class="tcard-head">
      <div><h2>{{ __('Recently updated') }}</h2><p>{{ __('Your latest stock listings.') }}</p></div>
      <a class="btn btn-primary btn-sm" href="{{ route('admin.listings.create') }}" wire:navigate>+ {{ __('Add listing') }}</a>
    </div>
    @if ($recent->isEmpty())
      <div class="empty">{{ __('No listings yet. Add your first surplus stock.') }}</div>
    @else
      <table class="adm">
        <thead><tr><th>{{ __('Listing') }}</th><th>{{ __('Category') }}</th><th>{{ __('Qty') }}</th><th>{{ __('Status') }}</th></tr></thead>
        <tbody>
        @foreach ($recent as $l)
          <tr>
            <td><span class="nm" style="font-weight:600">{{ $l->t('name') }}</span></td>
            <td>{{ $l->category->t('name') }}</td>
            <td class="num">{{ $l->quantity }} {{ __($l->unit) }}</td>
            <td><x-admin.status :status="$l->status" /></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>
