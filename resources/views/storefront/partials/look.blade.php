{{--
    «Comprar el look» (ADR 0036), común a todas las tiendas: la prenda de la ficha y otras de su
    colección, cada una con su talla, a la cesta de una vez. Funciona sin JavaScript.
    Variables: $look (StoreCatalog::look).
--}}
@if (($look ?? []) !== [])
    <section class="sf-look" aria-labelledby="sf-look-title">
        <h2 class="sf-display" id="sf-look-title">Comprar el look</h2>
        <form method="post" action="{{ route('cart.look') }}" data-look-form>
            @csrf
            <ul class="sf-look__items">
                @foreach ($look as $k => $piece)
                    <li class="sf-look__item">
                        @if ($k === 0)
                            <div class="sf-look__img"><img src="{{ $piece['image'] }}" {{ \App\Storefront\Photo::attributes($piece['image'], '(min-width: 700px) 280px, 50vw') }} alt="{{ $piece['name'] }}" loading="lazy"></div>
                        @else
                            <a class="sf-look__img" href="{{ $piece['url'] }}"><img src="{{ $piece['image'] }}" {{ \App\Storefront\Photo::attributes($piece['image'], '(min-width: 700px) 280px, 50vw') }} alt="{{ $piece['name'] }}" loading="lazy"></a>
                        @endif
                        <div class="sf-look__txt">
                            <h3>{{ $piece['name'] }}</h3>
                            @include('storefront.partials.price', ['price' => $piece['price'], 'discount' => $piece['discount']])
                            <label class="sf-sr" for="look-{{ $k }}">Talla de {{ $piece['name'] }}</label>
                            <select id="look-{{ $k }}" name="variant_ids[]" required @if ($k === 0) data-look-current @endif>
                                @if (count($piece['options']) > 1)<option value="">Elige talla</option>@endif
                                @foreach ($piece['options'] as $option)
                                    <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                                @endforeach
                                <option value="0">Sin esta prenda</option>
                            </select>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="sf-look__foot">
                <button class="sf-add" type="submit">Añadir el look a la cesta</button>
                <p class="sf-added" data-look-message aria-live="polite" @if (! session('look.added') && ! session('look.error')) hidden @endif>
                    {{ session('look.added') ?? session('look.error') }} <a href="{{ route('cart.show') }}">Ver la cesta</a>
                </p>
            </div>
        </form>
    </section>
@endif
