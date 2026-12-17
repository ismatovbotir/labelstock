<div style="display:contents">
  <div class="kpis">
    <div class="kpi"><div class="k">{{ __('Pending moderation') }}</div><div class="n"><em>{{ $pending }}</em></div><div class="d"><a href="{{ route('admin.moderation') }}" wire:navigate>{{ __('Open queue') }} →</a></div></div>
    <div class="kpi"><div class="k">{{ __('Visible on storefront') }}</div><div class="n">{{ number_format($live) }}</div><div class="d">{{ __('Approved, from paid sellers') }}</div></div>
    <div class="kpi"><div class="k">{{ __('Paid · unpaid sellers') }}</div><div class="n">{{ $paidSellers }} <span style="color:var(--faint)">·</span> <em>{{ $unpaidSellers }}</em></div>
      <div class="d">@if ($expiringSoon)<b class="warn">{{ $expiringSoon }}</b> {{ __('expire within 7 days') }}@else<a href="{{ route('admin.sellers') }}" wire:navigate>{{ __('Manage sellers') }} →</a>@endif</div></div>
    <div class="kpi"><div class="k">{{ __('Categories · shapes') }}</div><div class="n">{{ $categories }} <span style="color:var(--faint)">·</span> {{ $shapes }}</div><div class="d">{{ __('Catalog structure') }}</div></div>
  </div>

  <div class="tcard">
    <div class="tcard-head">
      <div><h2>{{ __('Waiting for moderation') }}</h2><p>{{ __('Oldest first. Approve to publish on the storefront.') }}</p></div>
      <a class="link" href="{{ route('admin.moderation') }}" wire:navigate>{{ __('All pending') }} →</a>
    </div>
    @if ($queue->isEmpty())
      <div class="empty">{{ __('Nothing to moderate.') }}</div>
    @else
      <table class="adm">
        <thead><tr><th>{{ __('Listing') }}</th><th>{{ __('Seller') }}</th><th>{{ __('Category') }}</th><th>{{ __('Submitted') }}</th></tr></thead>
        <tbody>
        @foreach ($queue as $l)
          <tr>
            <td><div class="lot"><span class="ic"><span class="roll"></span></span><span class="nm">{{ $l->t('name') }}</span></div></td>
            <td>{{ $l->seller->name }}</td>
            <td>{{ $l->category->t('name') }}</td>
            <td class="mono">{{ $l->submitted_at?->diffForHumans() }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>
