{{-- Una prenda del pedido con su foto. Variable: $line. --}}
<li>
    <span class="co-mini__img">@if ($line['image'])<img src="{{ $line['image'] }}" alt="" loading="lazy">@endif<b>{{ $line['quantity'] }}</b></span>
    <span class="co-mini__txt"><strong>{{ $line['name'] }}</strong><small>{{ $line['option'] }} · {{ $line['store'] }}</small></span>
    <span class="co-mini__price">{{ $line['total'] }}</span>
</li>
