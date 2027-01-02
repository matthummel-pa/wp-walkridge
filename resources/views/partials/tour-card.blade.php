@php
  /** @var array $tour */
  $btnClass = ! empty($tour['lantern']) ? 'btn btn-lantern btn-block' : 'btn btn-primary btn-block';
  $facts = array_filter([$tour['duration'] ?? '', $tour['capacity'] ?? '', $tour['difficulty'] ?? '']);
@endphp
<article class="tour-card @if(!empty($tour['lantern'])) tour-card--evening @endif" data-category="{{ $tour['category'] }}">
  <div class="tour-banner {{ $tour['banner'] }}">
    @if(!empty($tour['image']))
      <img class="tour-banner__img" src="{{ esc_url($tour['image']) }}" alt="" loading="lazy" width="768" height="512">
    @endif
    <span class="tour-kicker">{{ $tour['kicker'] }}</span>
  </div>
  <div class="tour-body">
    <h3 class="tour-card__title"><a href="{{ esc_url($tour['url']) }}">{{ $tour['title'] }}</a></h3>
    @if(!empty($tour['rating']))
      <p class="tour-rating"><span aria-hidden="true">★</span> {{ sprintf(/* translators: 1: average rating, 2: number of reviews */ _n('%1$s out of 5 (%2$d review)', '%1$s out of 5 (%2$d reviews)', $tour['rating']['count'], 'walkridge'), $tour['rating']['rating'], $tour['rating']['count']) }}</p>
    @endif
    @if($facts !== [])
      <ul class="tour-meta">
        @foreach($facts as $fact)
          <li class="chip">{{ $fact }}</li>
        @endforeach
      </ul>
    @endif
    @if(!empty($tour['excerpt']))
      <p class="desc">{{ $tour['excerpt'] }}</p>
    @endif
    <div class="tour-price-row">
      <span class="tour-price price">
        @if(!empty($tour['price_html']))
          {!! wp_kses_post($tour['price_html']) !!}@if($tour['price_unit'] !== '')<small> / {{ $tour['price_unit'] }}</small>@endif
        @elseif(!empty($tour['price']))
          ${{ number_format((float) $tour['price'], 0) }}@if($tour['price_unit'] !== '')<small> / {{ $tour['price_unit'] }}</small>@endif
        @endif
      </span>
    </div>
    @if(!empty($tour['cancel']))
      <p class="tour-cancel">{{ $tour['cancel'] }}</p>
    @endif
    <a href="{{ esc_url($tour['url']) }}" class="{{ $btnClass }}">{{ __('See dates & book', 'walkridge') }}<span class="visually-hidden">: {{ $tour['title'] }}</span></a>
  </div>
</article>
